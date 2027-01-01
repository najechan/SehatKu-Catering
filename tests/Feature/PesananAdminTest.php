<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PesananAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');
        Storage::fake('local');

        $this->admin = User::factory()->create();
    }

    private function kirimStatus(Pesanan $pesanan, string $tujuan, array $tambahan = [])
    {
        return $this->actingAs($this->admin)->patch(
            route('admin.pesanan.status', $pesanan),
            array_merge(['status_awal' => $pesanan->status, 'status' => $tujuan], $tambahan)
        );
    }

    // ---------- Akses ----------

    public function test_semua_rute_pesanan_admin_butuh_login(): void
    {
        $pesanan = Pesanan::factory()->denganBukti()->create();

        $this->get(route('admin.pesanan.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.pesanan.show', $pesanan))->assertRedirect(route('admin.login'));
        $this->get(route('admin.pesanan.bukti', $pesanan))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.pesanan.status', $pesanan), [
            'status_awal' => $pesanan->status, 'status' => Pesanan::DIBATALKAN,
        ])->assertRedirect(route('admin.login'));

        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status);
    }

    public function test_sidebar_menampilkan_tautan_pesanan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('href="' . route('admin.pesanan.index') . '"', false);
    }

    // ---------- Daftar ----------

    public function test_daftar_menampilkan_pesanan_terbaru_lebih_dulu(): void
    {
        Pesanan::factory()->create(['kode_pesanan' => 'CTR-0001']);
        Pesanan::factory()->create(['kode_pesanan' => 'CTR-0002']);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSeeInOrder(['CTR-0002', 'CTR-0001']);
    }

    public function test_daftar_menampilkan_kolom_status_dan_bukti(): void
    {
        $dengan = Pesanan::factory()->denganBukti()->create([
            'kode_pesanan' => 'CTR-0001', 'nama_pemesan' => 'Putri Najwa',
            'total_harga' => 94000, 'tanggal_antar' => '2026-12-20',
        ]);
        Pesanan::factory()->status(Pesanan::DIPROSES)->create(['kode_pesanan' => 'CTR-0002']);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Daftar pesanan')
            ->assertSee('Putri Najwa')
            ->assertSee('Rp94.000')
            ->assertSee('20 Des 2026')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Diproses')
            ->assertSee('>Ada</span>', false)
            ->assertSee('>Belum</span>', false)
            ->assertSee('href="' . route('admin.pesanan.show', $dengan) . '"', false);
    }

    public function test_daftar_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Pesanan tidak ditemukan.');
    }

    public function test_pencarian_berdasarkan_kode_dan_nama_tanpa_membedakan_huruf(): void
    {
        Pesanan::factory()->create(['kode_pesanan' => 'CTR-0001', 'nama_pemesan' => 'Rani Putri']);
        Pesanan::factory()->create(['kode_pesanan' => 'CTR-0002', 'nama_pemesan' => 'Dimas Aditya']);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index', ['q' => 'ctr-0002']))
            ->assertOk()
            ->assertSee('Dimas Aditya')
            ->assertDontSee('Rani Putri');

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index', ['q' => 'rani']))
            ->assertOk()
            ->assertSee('Rani Putri')
            ->assertDontSee('Dimas Aditya');
    }

    public function test_karakter_khusus_pencarian_dibaca_apa_adanya(): void
    {
        Pesanan::factory()->create(['nama_pemesan' => 'Rani Putri']);

        foreach (['%', '_'] as $kata) {
            $this->actingAs($this->admin)
                ->get(route('admin.pesanan.index', ['q' => $kata]))
                ->assertOk()
                ->assertSee('Pesanan tidak ditemukan.');
        }
    }

    public function test_filter_status(): void
    {
        Pesanan::factory()->create(['nama_pemesan' => 'Pelanggan Menunggu']);
        Pesanan::factory()->status(Pesanan::DIPROSES)->create(['nama_pemesan' => 'Pelanggan Diproses']);
        Pesanan::factory()->status(Pesanan::SELESAI)->create(['nama_pemesan' => 'Pelanggan Selesai']);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index', ['status' => Pesanan::DIPROSES]))
            ->assertOk()
            ->assertSee('Pelanggan Diproses')
            ->assertDontSee('Pelanggan Menunggu')
            ->assertDontSee('Pelanggan Selesai');
    }

    public function test_status_tidak_dikenal_dan_parameter_array_diabaikan(): void
    {
        Pesanan::factory()->create(['nama_pemesan' => 'Rani Putri']);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index', ['status' => 'ngawur']))
            ->assertOk()
            ->assertSee('Rani Putri');

        $this->actingAs($this->admin)->get('/admin/pesanan?q[]=a&status[]=b')->assertOk();
    }

    public function test_daftar_dipecah_per_halaman_dan_pencarian_ikut_di_tautan(): void
    {
        config(['sehatku.pesanan_per_halaman' => 2]);

        foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
            Pesanan::factory()->create(['nama_pemesan' => "Pelanggan {$huruf}"]);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Pelanggan E')
            ->assertSee('Pelanggan D')
            ->assertDontSee('Pelanggan C')
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index', ['q' => 'Pelanggan']))
            ->assertOk()
            ->assertSee('q=Pelanggan');
    }

    public function test_daftar_tidak_menjalankan_query_berulang(): void
    {
        Pesanan::factory()->count(5)->create();

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.pesanan.index'))->assertOk();

        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_nama_pemesan_di_escape_pada_daftar(): void
    {
        Pesanan::factory()->create(['nama_pemesan' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------- Detail ----------

    public function test_detail_menampilkan_data_rincian_dan_tautan_whatsapp(): void
    {
        $pesanan = Pesanan::factory()->create([
            'kode_pesanan' => 'CTR-0001', 'nama_pemesan' => 'Putri Najwa', 'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh No. 12, Pekanbaru', 'tanggal_antar' => '2026-12-20',
            'total_harga' => 94000, 'total_kalori' => 1210,
        ]);
        $ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa']);
        DetailPesanan::factory()->for($pesanan, 'pesanan')->for($ayam, 'menu')
            ->create(['jumlah' => 2, 'harga_satuan' => 32000, 'kalori_satuan' => 380, 'subtotal' => 64000]);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Pesanan CTR-0001')
            ->assertSee('Putri Najwa')
            ->assertSee('081234567890')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('Jl. Contoh No. 12, Pekanbaru')
            ->assertSee('Desember 2026')
            ->assertSee('Ayam Quinoa')
            ->assertSee('Rp32.000')
            ->assertSee('Rp64.000')
            ->assertSee('Rp94.000')
            ->assertSee('1.210 kkal');
    }

    public function test_detail_menampilkan_bukti_bayar_lewat_rute_admin(): void
    {
        $pesanan = Pesanan::factory()->denganBukti()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('src="' . route('admin.pesanan.bukti', $pesanan) . '"', false)
            ->assertSee('Buka ukuran penuh');
    }

    public function test_detail_tanpa_bukti_menampilkan_keterangan(): void
    {
        $pesanan = Pesanan::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Pelanggan belum mengunggah bukti bayar.');
    }

    public function test_detail_pesanan_yang_tidak_ada_mengembalikan_404(): void
    {
        $this->actingAs($this->admin)->get('/admin/pesanan/9999')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/pesanan/abc')->assertNotFound();
    }

    public function test_detail_memuat_relasi_tanpa_query_berulang(): void
    {
        $pesanan = Pesanan::factory()->create();
        foreach (Menu::factory()->count(4)->create() as $menu) {
            DetailPesanan::factory()->for($pesanan, 'pesanan')->for($menu, 'menu')->create();
        }

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.pesanan.show', $pesanan))->assertOk();

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    public function test_data_pemesan_di_escape_pada_detail(): void
    {
        $pesanan = Pesanan::factory()->create([
            'nama_pemesan' => '<script>alert(1)</script>',
            'alamat' => 'Jl. <b>Contoh</b> No. 12',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>Contoh</b>', false);
    }

    // ---------- Bukti bayar ----------

    public function test_bukti_bayar_disajikan_untuk_admin_yang_login(): void
    {
        $path = UploadedFile::fake()->image('transfer.jpg', 300, 300)->store('bukti-bayar', 'local');
        $pesanan = Pesanan::factory()->denganBukti($path)->create();

        $respons = $this->actingAs($this->admin)->get(route('admin.pesanan.bukti', $pesanan));

        $respons->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('image/', (string) $respons->headers->get('Content-Type'));
    }

    public function test_bukti_bayar_tidak_ada_mengembalikan_404(): void
    {
        $tanpaBukti = Pesanan::factory()->create();
        $berkasHilang = Pesanan::factory()->denganBukti('bukti-bayar/tidak-ada.jpg')->create();

        $this->actingAs($this->admin)->get(route('admin.pesanan.bukti', $tanpaBukti))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.pesanan.bukti', $berkasHilang))->assertNotFound();
    }

    public function test_bukti_bayar_di_luar_folder_bukti_ditolak(): void
    {
        Storage::disk('local')->put('rahasia.txt', 'isi rahasia');

        foreach (['rahasia.txt', 'bukti-bayar/../rahasia.txt'] as $path) {
            $pesanan = Pesanan::factory()->denganBukti($path)->create();

            $this->actingAs($this->admin)->get(route('admin.pesanan.bukti', $pesanan))->assertNotFound();
        }
    }

    // ---------- Ubah status ----------

    public function test_form_status_hanya_menawarkan_perpindahan_yang_diizinkan(): void
    {
        $pesanan = Pesanan::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('value="diproses"', false)
            ->assertSee('value="dibatalkan"', false)
            ->assertDontSee('value="selesai"', false)
            ->assertDontSee('value="diantar"', false)
            ->assertSee('name="status_awal"', false);
    }

    public function test_status_akhir_tidak_punya_form_ubah(): void
    {
        foreach ([Pesanan::SELESAI, Pesanan::DIBATALKAN] as $status) {
            $pesanan = Pesanan::factory()->status($status)->create();

            $this->actingAs($this->admin)
                ->get(route('admin.pesanan.show', $pesanan))
                ->assertOk()
                ->assertSee('tidak dapat diubah lagi')
                ->assertDontSee('name="status_awal"', false);
        }
    }

    public function test_kotak_centang_di_luar_sistem_hanya_tampil_jika_belum_ada_bukti(): void
    {
        $tanpa = Pesanan::factory()->create();
        $dengan = Pesanan::factory()->denganBukti()->create();

        $this->actingAs($this->admin)->get(route('admin.pesanan.show', $tanpa))
            ->assertSee('name="tanpa_bukti"', false);

        $this->actingAs($this->admin)->get(route('admin.pesanan.show', $dengan))
            ->assertDontSee('name="tanpa_bukti"', false);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function perpindahanValid(): array
    {
        return [
            'menunggu ke dibatalkan' => [Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::DIBATALKAN],
            'diproses ke menunggu (mundur)' => [Pesanan::DIPROSES, Pesanan::MENUNGGU_PEMBAYARAN],
            'diproses ke diantar' => [Pesanan::DIPROSES, Pesanan::DIANTAR],
            'diproses ke dibatalkan' => [Pesanan::DIPROSES, Pesanan::DIBATALKAN],
            'diantar ke diproses (mundur)' => [Pesanan::DIANTAR, Pesanan::DIPROSES],
            'diantar ke selesai' => [Pesanan::DIANTAR, Pesanan::SELESAI],
            'diantar ke dibatalkan' => [Pesanan::DIANTAR, Pesanan::DIBATALKAN],
        ];
    }

    #[DataProvider('perpindahanValid')]
    public function test_perpindahan_status_yang_diizinkan_berhasil(string $awal, string $tujuan): void
    {
        $pesanan = Pesanan::factory()->status($awal)->create(['kode_pesanan' => 'CTR-0001']);

        $this->kirimStatus($pesanan, $tujuan)
            ->assertRedirect(route('admin.pesanan.show', $pesanan))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', 'Status pesanan CTR-0001 diubah menjadi ' . Pesanan::DAFTAR_STATUS[$tujuan] . '.');

        $this->assertSame($tujuan, $pesanan->fresh()->status);
    }

    public function test_menunggu_ke_diproses_berhasil_jika_bukti_sudah_ada(): void
    {
        $pesanan = Pesanan::factory()->denganBukti()->create();

        $this->kirimStatus($pesanan, Pesanan::DIPROSES)->assertSessionHasNoErrors();

        $this->assertSame(Pesanan::DIPROSES, $pesanan->fresh()->status);
    }

    public function test_menunggu_ke_diproses_tanpa_bukti_ditolak_kecuali_dikonfirmasi_di_luar_sistem(): void
    {
        $pesanan = Pesanan::factory()->create();

        $this->kirimStatus($pesanan, Pesanan::DIPROSES)
            ->assertRedirect(route('admin.pesanan.show', $pesanan))
            ->assertSessionHas('galat', fn ($pesan) => str_contains($pesan, 'belum mengunggah bukti bayar'));

        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status);

        $this->kirimStatus($pesanan, Pesanan::DIPROSES, ['tanpa_bukti' => '1'])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('galat');

        $this->assertSame(Pesanan::DIPROSES, $pesanan->fresh()->status);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function perpindahanTidakValid(): array
    {
        return [
            'menunggu ke selesai' => [Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::SELESAI],
            'menunggu ke diantar' => [Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::DIANTAR],
            'diproses ke selesai' => [Pesanan::DIPROSES, Pesanan::SELESAI],
            'diantar ke menunggu' => [Pesanan::DIANTAR, Pesanan::MENUNGGU_PEMBAYARAN],
            'selesai ke diproses' => [Pesanan::SELESAI, Pesanan::DIPROSES],
            'selesai ke dibatalkan' => [Pesanan::SELESAI, Pesanan::DIBATALKAN],
            'dibatalkan ke menunggu' => [Pesanan::DIBATALKAN, Pesanan::MENUNGGU_PEMBAYARAN],
            'status tidak dikenal' => [Pesanan::DIPROSES, 'ngawur'],
            'status kosong' => [Pesanan::DIPROSES, ''],
        ];
    }

    #[DataProvider('perpindahanTidakValid')]
    public function test_perpindahan_status_yang_tidak_diizinkan_ditolak(string $awal, string $tujuan): void
    {
        $pesanan = Pesanan::factory()->status($awal)->denganBukti()->create();

        $this->kirimStatus($pesanan, $tujuan)->assertSessionHasErrors('status');

        $this->assertSame($awal, $pesanan->fresh()->status);
    }

    public function test_halaman_kedaluwarsa_ditolak(): void
    {
        $pesanan = Pesanan::factory()->denganBukti()->create();

        // Admin lain mengubah status setelah halaman ini dibuka.
        $pesanan->update(['status' => Pesanan::DIPROSES]);

        $this->actingAs($this->admin)
            ->patch(route('admin.pesanan.status', $pesanan), [
                'status_awal' => Pesanan::MENUNGGU_PEMBAYARAN,
                'status' => Pesanan::DIBATALKAN,
            ])
            ->assertSessionHasErrors('status_awal');

        $this->assertSame(Pesanan::DIPROSES, $pesanan->fresh()->status);
    }

    public function test_status_awal_wajib_ada(): void
    {
        $pesanan = Pesanan::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.pesanan.status', $pesanan), ['status' => Pesanan::DIBATALKAN])
            ->assertSessionHasErrors('status_awal');

        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status);
    }

    public function test_hanya_status_yang_berubah(): void
    {
        $pesanan = Pesanan::factory()->denganBukti()->create([
            'nama_pemesan' => 'Putri Najwa', 'total_harga' => 94000, 'alamat' => 'Jl. Contoh No. 12',
        ]);

        $this->kirimStatus($pesanan, Pesanan::DIPROSES, ['nama_pemesan' => 'Orang Lain', 'total_harga' => 1]);

        $segar = $pesanan->fresh();

        $this->assertSame('Putri Najwa', $segar->nama_pemesan);
        $this->assertSame(94000, $segar->total_harga);
        $this->assertSame(Pesanan::DIPROSES, $segar->status);
    }
}