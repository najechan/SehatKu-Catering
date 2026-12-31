<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CekPesananTest extends TestCase
{
    use RefreshDatabase;

    private Pesanan $pesanan;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');

        $this->pesanan = Pesanan::factory()->create([
            'kode_pesanan' => 'CTR-0001',
            'nama_pemesan' => 'Putri Najwa',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 12, Pekanbaru',
            'tanggal_antar' => '2026-12-20',
            'total_harga' => 94000,
            'total_kalori' => 1210,
        ]);

        $ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa']);
        $nasi = Menu::factory()->create(['nama' => 'Nasi Merah']);

        DetailPesanan::factory()->for($this->pesanan, 'pesanan')->for($ayam, 'menu')
            ->create(['jumlah' => 2, 'harga_satuan' => 32000, 'kalori_satuan' => 380, 'subtotal' => 64000]);
        DetailPesanan::factory()->for($this->pesanan, 'pesanan')->for($nasi, 'menu')
            ->create(['jumlah' => 1, 'harga_satuan' => 30000, 'kalori_satuan' => 450, 'subtotal' => 30000]);
    }

    private function sesiTerverifikasi(): array
    {
        return ['pesanan_dicek' => 'CTR-0001'];
    }

    private function unggah(UploadedFile $berkas, array $tambahan = [])
    {
        return $this->withSession($this->sesiTerverifikasi())
            ->from(route('pesanan.cek'))
            ->post(route('pesanan.bukti'), array_merge([
                'kode_pesanan' => 'CTR-0001',
                'bukti_bayar' => $berkas,
            ], $tambahan));
    }

    // ---------- Verifikasi ----------

    public function test_halaman_cek_menampilkan_form_dan_navbar(): void
    {
        $this->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('Kode pesanan')
            ->assertSee('4 digit terakhir HP')
            ->assertSee('Cek pesanan')
            ->assertSee('Cek pesanan Anda terlebih dahulu untuk mengunggah bukti bayar');
    }

    public function test_kode_pesanan_terakhir_mengisi_kolom_kode(): void
    {
        $this->withSession(['pesanan_terakhir' => 'CTR-0001'])
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('value="CTR-0001"', false);
    }

    public function test_verifikasi_berhasil_dan_menampilkan_rincian(): void
    {
        $this->from(route('pesanan.cek'))
            ->post(route('pesanan.verifikasi'), ['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '7890'])
            ->assertRedirect(route('pesanan.cek'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('pesanan_dicek', 'CTR-0001');

        $this->withSession($this->sesiTerverifikasi())
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('Putri Najwa')
            ->assertSee('Jl. Contoh No. 12, Pekanbaru')
            ->assertSee('Desember 2026')
            ->assertSee('Ayam Quinoa')
            ->assertSee('Nasi Merah')
            ->assertSee('Rp94.000')
            ->assertSee('1.210 kkal')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Unggah bukti bayar');
    }

    public function test_kode_dinormalisasi_huruf_besar_dan_spasi(): void
    {
        $this->post(route('pesanan.verifikasi'), ['kode_pesanan' => '  ctr-0001 ', 'empat_digit_hp' => '7890'])
            ->assertSessionHas('pesanan_dicek', 'CTR-0001');
    }

    public function test_digit_salah_dan_kode_tidak_ada_menghasilkan_pesan_yang_sama(): void
    {
        $pesan = 'Kode pesanan atau 4 digit terakhir nomor HP tidak cocok.';

        $this->from(route('pesanan.cek'))
            ->post(route('pesanan.verifikasi'), ['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '0000'])
            ->assertRedirect(route('pesanan.cek'))
            ->assertSessionHas('galat', $pesan)
            ->assertSessionMissing('pesanan_dicek');

        $this->from(route('pesanan.cek'))
            ->post(route('pesanan.verifikasi'), ['kode_pesanan' => 'CTR-9999', 'empat_digit_hp' => '7890'])
            ->assertRedirect(route('pesanan.cek'))
            ->assertSessionHas('galat', $pesan)
            ->assertSessionMissing('pesanan_dicek');
    }

    /** @return array<string, array{0: array<string, string>, 1: string}> */
    public static function inputCekTidakValid(): array
    {
        return [
            'kode kosong' => [['kode_pesanan' => '', 'empat_digit_hp' => '7890'], 'kode_pesanan'],
            'digit kosong' => [['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => ''], 'empat_digit_hp'],
            'digit kurang dari 4' => [['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '789'], 'empat_digit_hp'],
            'digit lebih dari 4' => [['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '78901'], 'empat_digit_hp'],
            'digit berisi huruf' => [['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '78ab'], 'empat_digit_hp'],
        ];
    }

    #[DataProvider('inputCekTidakValid')]
    public function test_input_cek_tidak_valid_ditolak(array $data, string $kolom): void
    {
        $this->post(route('pesanan.verifikasi'), $data)
            ->assertSessionHasErrors($kolom)
            ->assertSessionMissing('pesanan_dicek');
    }

    public function test_percobaan_tebakan_dibatasi(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('pesanan.verifikasi'), ['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '0000'])
                ->assertStatus(302);
        }

        $this->post(route('pesanan.verifikasi'), ['kode_pesanan' => 'CTR-0001', 'empat_digit_hp' => '7890'])
            ->assertStatus(429);
    }

    public function test_pesanan_dibatalkan_ditampilkan_tanpa_form_unggah(): void
    {
        $this->pesanan->update(['status' => Pesanan::DIBATALKAN]);

        $this->withSession($this->sesiTerverifikasi())
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('name="bukti_bayar"', false)
            ->assertSee('sudah tidak menerima unggahan bukti bayar');
    }

    public function test_status_diproses_ditandai_dan_form_unggah_tidak_tampil(): void
    {
        $this->pesanan->update(['status' => Pesanan::DIPROSES]);

        $this->withSession($this->sesiTerverifikasi())
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSee('aria-current="step"', false)
            ->assertDontSee('name="bukti_bayar"', false);
    }

    public function test_sesi_dengan_pesanan_yang_sudah_tidak_ada_dibersihkan(): void
    {
        $this->withSession(['pesanan_dicek' => 'CTR-7777'])
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertSessionMissing('pesanan_dicek');
    }

    public function test_data_pemesan_di_halaman_cek_di_escape(): void
    {
        $this->pesanan->update(['nama_pemesan' => '<script>alert(1)</script>']);

        $this->withSession($this->sesiTerverifikasi())
            ->get(route('pesanan.cek'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_halaman_cek_memuat_relasi_tanpa_query_berulang(): void
    {
        foreach (Menu::factory()->count(4)->create() as $menu) {
            DetailPesanan::factory()->for($this->pesanan, 'pesanan')->for($menu, 'menu')->create();
        }

        DB::enableQueryLog();
        $this->withSession($this->sesiTerverifikasi())->get(route('pesanan.cek'))->assertOk();

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    // ---------- Unggah bukti bayar ----------

    public function test_unggah_bukti_bayar_berhasil_dan_tersimpan_di_disk_privat(): void
    {
        Storage::fake('local');

        $this->unggah(UploadedFile::fake()->image('transfer.jpg', 600, 800)->size(500))
            ->assertRedirect(route('pesanan.cek'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $pesanan = $this->pesanan->fresh();

        $this->assertStringStartsWith('bukti-bayar/', $pesanan->bukti_bayar);
        Storage::disk('local')->assertExists($pesanan->bukti_bayar);
        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->status);
    }

    public function test_nama_berkas_tidak_memakai_nama_dari_pengguna(): void
    {
        Storage::fake('local');

        $this->unggah(UploadedFile::fake()->image('../../rahasia.png', 300, 300));

        $path = $this->pesanan->fresh()->bukti_bayar;

        $this->assertStringNotContainsString('rahasia', $path);
        $this->assertStringNotContainsString('..', $path);
    }

    public function test_unggah_ulang_menghapus_berkas_lama(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-bayar/lama.jpg', 'isi lama');
        $this->pesanan->update(['bukti_bayar' => 'bukti-bayar/lama.jpg']);

        $this->unggah(UploadedFile::fake()->image('baru.png', 300, 300))
            ->assertSessionHasNoErrors();

        $baru = $this->pesanan->fresh()->bukti_bayar;

        Storage::disk('local')->assertMissing('bukti-bayar/lama.jpg');
        Storage::disk('local')->assertExists($baru);
        $this->assertNotSame('bukti-bayar/lama.jpg', $baru);
    }

    public function test_unggah_tanpa_verifikasi_ditolak(): void
    {
        Storage::fake('local');

        $this->from(route('pesanan.cek'))
            ->post(route('pesanan.bukti'), [
                'kode_pesanan' => 'CTR-0001',
                'bukti_bayar' => UploadedFile::fake()->image('transfer.jpg'),
            ])
            ->assertRedirect(route('pesanan.cek'))
            ->assertSessionHas('galat');

        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->assertNull($this->pesanan->fresh()->bukti_bayar);
    }

    public function test_unggah_dengan_kode_yang_tidak_sesuai_sesi_ditolak(): void
    {
        Storage::fake('local');
        Pesanan::factory()->create(['kode_pesanan' => 'CTR-0002']);

        $this->unggah(UploadedFile::fake()->image('transfer.jpg'), ['kode_pesanan' => 'CTR-0002'])
            ->assertSessionHas('galat');

        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_unggah_ditolak_jika_status_bukan_menunggu_pembayaran(): void
    {
        Storage::fake('local');
        $this->pesanan->update(['status' => Pesanan::DIPROSES]);

        $this->unggah(UploadedFile::fake()->image('transfer.jpg'))
            ->assertSessionHas('galat');

        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->assertNull($this->pesanan->fresh()->bukti_bayar);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function berkasTidakValid(): array
    {
        return [
            'pdf' => ['bukti.pdf', 'application/pdf'],
            'teks' => ['catatan.txt', 'text/plain'],
            'svg' => ['gambar.svg', 'image/svg+xml'],
            'skrip php bernama jpg' => ['shell.jpg', 'text/x-php'],
        ];
    }

    #[DataProvider('berkasTidakValid')]
    public function test_jenis_berkas_selain_jpg_dan_png_ditolak(string $nama, string $mime): void
    {
        Storage::fake('local');

        $this->unggah(UploadedFile::fake()->create($nama, 100, $mime))
            ->assertSessionHasErrors('bukti_bayar');

        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->assertNull($this->pesanan->fresh()->bukti_bayar);
    }

    public function test_berkas_lebih_dari_batas_ukuran_ditolak(): void
    {
        Storage::fake('local');

        $this->unggah(UploadedFile::fake()->image('besar.jpg', 100, 100)->size(3000))
            ->assertSessionHasErrors('bukti_bayar');

        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_unggah_tanpa_berkas_ditolak(): void
    {
        $this->withSession($this->sesiTerverifikasi())
            ->from(route('pesanan.cek'))
            ->post(route('pesanan.bukti'), ['kode_pesanan' => 'CTR-0001'])
            ->assertSessionHasErrors('bukti_bayar');
    }

    public function test_disk_penyimpanan_bukti_berada_di_folder_privat(): void
    {
        $root = str_replace('\\', '/', (string) config('filesystems.disks.local.root'));

        $this->assertStringEndsWith('app/private', $root);
        $this->assertStringNotContainsString('public', $root);
    }
}