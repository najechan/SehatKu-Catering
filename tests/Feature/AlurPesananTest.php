<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurPesananTest extends TestCase
{
    use RefreshDatabase;

    private Menu $ayam;

    private Menu $nasi;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');
        Storage::fake('local');

        // Waktu dibekukan: hari ini 10 Desember 2026, sehingga tanggal antar paling cepat 11 Desember.
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $kategori = Kategori::factory()->create(['nama' => 'Tinggi protein', 'slug' => 'tinggi-protein']);

        $this->ayam = Menu::factory()->for($kategori, 'kategori')->unggulan()->create([
            'nama' => 'Ayam Quinoa', 'harga' => 32000, 'kalori' => 380,
        ]);
        $this->nasi = Menu::factory()->for($kategori, 'kategori')->create([
            'nama' => 'Nasi Merah', 'harga' => 30000, 'kalori' => 450,
        ]);
    }

    /** Pelanggan memesan dari beranda sampai halaman berhasil. Mengembalikan pesanan yang dibuat. */
    private function pelangganMemesan(): Pesanan
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Makan sehat, kalori terukur')
            ->assertSee('Ayam Quinoa');

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Ayam Quinoa')
            ->assertSee('Nasi Merah');

        $this->get(route('menu.show', $this->ayam))
            ->assertOk()
            ->assertSee('Rp32.000')
            ->assertSee('380 kkal');

        // Kalkulator (data prototipe: perempuan 21 tahun, 55 kg, 160 cm, aktivitas ringan, menjaga berat badan).
        $this->post(route('kalkulator.hitung'), [
            'jenis_kelamin' => 'perempuan', 'usia' => '21', 'berat' => '55',
            'tinggi' => '160', 'aktivitas' => 'ringan', 'tujuan' => 'jaga',
        ])->assertRedirect(route('kalkulator.index'));

        $this->get(route('kalkulator.index'))
            ->assertOk()
            ->assertSee('1.284')
            ->assertSee('1.766')
            ->assertSee('Ayam Quinoa')
            ->assertSee('Nasi Merah');

        // Tambah satu menu dari halaman kalkulator dan satu lagi dari halaman detail.
        $this->from(route('kalkulator.index'))
            ->post(route('keranjang.tambah'), ['menu_id' => $this->nasi->id, 'jumlah' => 1])
            ->assertRedirect(route('kalkulator.index'))
            ->assertSessionHas('sukses');

        $this->from(route('menu.show', $this->ayam))
            ->post(route('keranjang.tambah'), ['menu_id' => $this->ayam->id, 'jumlah' => 2])
            ->assertRedirect(route('menu.show', $this->ayam))
            ->assertSessionHas('sukses');

        $this->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Rp64.000')
            ->assertSee('760 kkal')
            ->assertSee('Rp30.000')
            ->assertSee('Rp94.000')
            ->assertSee('1.210 kkal')
            ->assertSee('Data pemesan');

        $this->post(route('checkout.store'), [
            'nama_pemesan' => 'Putri Najwa',
            'no_hp' => '0812-3456-7890',
            'alamat' => 'Jl. Contoh No. 12, Pekanbaru',
            'tanggal_antar' => '2026-12-11',
        ])
            ->assertRedirect(route('pesanan.berhasil'))
            ->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();

        $this->get(route('pesanan.berhasil'))
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Rp94.000')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Konfirmasi via WhatsApp');

        return $pesanan;
    }

    /** Pelanggan mengecek pesanannya dengan 4 digit terakhir HP, lalu mengunggah bukti bayar. */
    private function pelangganCekDanUnggah(Pesanan $pesanan): void
    {
        // Kode pesanan terakhir sudah terisi di kolom, tetapi rincian belum tampil sebelum diverifikasi.
        $this->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('value="' . $pesanan->kode_pesanan . '"', false)
            ->assertDontSee('Putri Najwa');

        $this->post(route('pesanan.verifikasi'), [
            'kode_pesanan' => $pesanan->kode_pesanan,
            'empat_digit_hp' => '7890',
        ])->assertRedirect(route('pesanan.cek'));

        $this->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('Putri Najwa')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Unggah bukti bayar');

        $this->from(route('pesanan.cek'))
            ->post(route('pesanan.bukti'), [
                'kode_pesanan' => $pesanan->kode_pesanan,
                'bukti_bayar' => UploadedFile::fake()->image('transfer.jpg', 600, 800),
            ])
            ->assertRedirect(route('pesanan.cek'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');
    }

    public function test_pelanggan_menyelesaikan_pesanan_tanpa_akun(): void
    {
        $pesanan = $this->pelangganMemesan();
        $this->pelangganCekDanUnggah($pesanan);

        $pesanan->refresh();

        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->status);
        $this->assertSame('081234567890', $pesanan->no_hp);
        $this->assertSame(94000, $pesanan->total_harga);
        $this->assertSame(1210, $pesanan->total_kalori);
        $this->assertSame(2, $pesanan->detail()->count());
        $this->assertNotNull($pesanan->bukti_bayar);
        Storage::disk('local')->assertExists($pesanan->bukti_bayar);

        // NF-01: seluruh alur selesai tanpa membuat akun dan tanpa login.
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_siklus_pesanan_dari_pelanggan_sampai_selesai_oleh_admin(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Uji',
            'email' => 'admin.uji@sehatku.test',
            'password' => 'rahasia123',
        ]);

        // 1. Pelanggan memesan dan mengunggah bukti bayar.
        $pesanan = $this->pelangganMemesan();
        $this->pelangganCekDanUnggah($pesanan);

        // 2. Pemilik usaha membuka peramban lain dan masuk.
        $this->flushSession();

        $this->post(route('admin.login.store'), [
            'email' => 'admin.uji@sehatku.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        // 3. Dashboard: satu pesanan menunggu pembayaran, rekap besok belum menghitungnya.
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('kartu', fn ($k) => $k['menungguPembayaran'] === 1 && $k['pesananHariIni'] === 1)
            ->assertSee('Belum ada pesanan yang diproses untuk tanggal ini.')
            ->assertSee('Ada 1 pesanan untuk tanggal ini yang masih menunggu pembayaran');

        // 4. Daftar, detail, dan bukti bayar.
        $this->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Putri Najwa')
            ->assertSee('>Ada</span>', false);

        $this->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Ayam Quinoa')
            ->assertSee('Nasi Merah')
            ->assertSee('Rp94.000');

        $this->get(route('admin.pesanan.bukti', $pesanan))->assertOk();

        // 5. Diproses: sekarang masuk rekap dapur untuk tanggal antar.
        $this->patch(route('admin.pesanan.status', $pesanan), [
            'status_awal' => Pesanan::MENUNGGU_PEMBAYARAN,
            'status' => Pesanan::DIPROSES,
        ])->assertSessionHasNoErrors()->assertSessionHas('sukses');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rekap menu untuk diantar 11 Desember 2026')
            ->assertSee('Ayam Quinoa')
            ->assertSee('2 porsi')
            ->assertSee('Nasi Merah')
            ->assertSee('1 porsi')
            ->assertSee('3 porsi');

        // 6. Diantar, lalu selesai.
        $this->patch(route('admin.pesanan.status', $pesanan), [
            'status_awal' => Pesanan::DIPROSES,
            'status' => Pesanan::DIANTAR,
        ])->assertSessionHasNoErrors();

        $this->patch(route('admin.pesanan.status', $pesanan), [
            'status_awal' => Pesanan::DIANTAR,
            'status' => Pesanan::SELESAI,
        ])->assertSessionHasNoErrors();

        $this->assertSame(Pesanan::SELESAI, $pesanan->fresh()->status);

        // 7. Admin keluar.
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();

        // 8. Pelanggan mengecek lagi: pesanannya selesai dan tidak menerima bukti bayar baru.
        $this->flushSession();

        $this->post(route('pesanan.verifikasi'), [
            'kode_pesanan' => $pesanan->kode_pesanan,
            'empat_digit_hp' => '7890',
        ])->assertRedirect(route('pesanan.cek'));

        $this->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('sudah tidak menerima unggahan bukti bayar (status: Selesai)')
            ->assertDontSee('name="bukti_bayar"', false);
    }
}