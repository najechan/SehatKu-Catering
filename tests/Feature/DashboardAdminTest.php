<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('id');

        // Waktu dibekukan: hari ini 31 Desember 2026, sehingga "besok" adalah 1 Januari 2027.
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00'));

        $this->admin = User::factory()->create(['name' => 'Putri Najwa']);
    }

    /** @param list<array{0: Menu, 1: int}> $isi */
    private function pesanan(string $status, string $tanggalAntar, array $isi): Pesanan
    {
        $pesanan = Pesanan::factory()->status($status)->create(['tanggal_antar' => $tanggalAntar]);

        foreach ($isi as [$menu, $jumlah]) {
            DetailPesanan::factory()->for($pesanan, 'pesanan')->for($menu, 'menu')
                ->create(['jumlah' => $jumlah, 'subtotal' => $jumlah * 32000]);
        }

        return $pesanan;
    }

    public function test_dashboard_butuh_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_menampilkan_sapaan_kartu_dan_tautannya(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Selamat datang, Putri Najwa.')
            ->assertSee('Pesanan hari ini')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Menu aktif')
            ->assertSee('Total pesanan bulan ini')
            ->assertSee('href="' . route('admin.pesanan.index', ['status' => Pesanan::MENUNGGU_PEMBAYARAN]) . '"', false)
            ->assertSee('href="' . route('admin.menu.index') . '"', false);
    }

    public function test_kartu_statistik_dihitung_dengan_benar(): void
    {
        Pesanan::factory()->create();                                   // hari ini, menunggu pembayaran
        Pesanan::factory()->status(Pesanan::DIPROSES)->create();        // hari ini
        Pesanan::factory()->status(Pesanan::DIBATALKAN)->create();      // hari ini, dibatalkan (tidak dihitung)
        Pesanan::factory()->status(Pesanan::SELESAI)->create(['created_at' => '2026-12-30 09:00:00']);
        Pesanan::factory()->create(['created_at' => '2026-11-30 12:00:00']); // bulan lalu, masih menunggu

        Menu::factory()->count(2)->create();
        Menu::factory()->nonaktif()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('kartu', [
                'pesananHariIni' => 2,
                'menungguPembayaran' => 2,
                'menuAktif' => 2,
                'pesananBulanIni' => 3,
            ]);
    }

    public function test_kartu_bernilai_nol_saat_belum_ada_data(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('kartu', [
                'pesananHariIni' => 0,
                'menungguPembayaran' => 0,
                'menuAktif' => 0,
                'pesananBulanIni' => 0,
            ]);
    }

    public function test_rekap_bawaan_adalah_besok_dan_menampilkan_porsi_per_menu(): void
    {
        $ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa']);
        $nasi = Menu::factory()->create(['nama' => 'Nasi Merah']);

        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$ayam, 2], [$nasi, 1]]);
        $this->pesanan(Pesanan::SELESAI, '2027-01-01', [[$ayam, 1]]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rekap menu untuk diantar 1 Januari 2027')
            ->assertSee('Dasar perencanaan bahan')
            ->assertSee('Ayam Quinoa')
            ->assertSee('3 porsi')
            ->assertSee('Nasi Merah')
            ->assertSee('1 porsi')
            ->assertSee('4 porsi')
            ->assertSee('2 pesanan')
            ->assertSee('Dihitung dari pesanan berstatus Diproses, Diantar, dan Selesai.')
            ->assertViewHas('tanggal', fn ($t) => $t->toDateString() === '2027-01-01');
    }

    public function test_pesanan_menunggu_pembayaran_tidak_dihitung_tetapi_diberitahukan(): void
    {
        $ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa']);

        $this->pesanan(Pesanan::MENUNGGU_PEMBAYARAN, '2027-01-01', [[$ayam, 9]]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pesanan yang diproses untuk tanggal ini.')
            ->assertDontSee('9 porsi')
            ->assertSee('Ada 1 pesanan untuk tanggal ini yang masih menunggu pembayaran dan belum dihitung.')
            ->assertSee('Lihat pesanan menunggu pembayaran');
    }

    public function test_tanggal_dipilih_lewat_parameter(): void
    {
        $ayam = Menu::factory()->create(['nama' => 'Ayam Quinoa']);
        $nasi = Menu::factory()->create(['nama' => 'Nasi Merah']);

        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$nasi, 7]]);
        $this->pesanan(Pesanan::DIPROSES, '2027-01-05', [[$ayam, 3]]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard', ['tanggal' => '2027-01-05']))
            ->assertOk()
            ->assertSee('Rekap menu untuk diantar 5 Januari 2027')
            ->assertSee('Ayam Quinoa')
            ->assertSee('3 porsi')
            ->assertDontSee('Nasi Merah')
            ->assertSee('value="2027-01-05"', false);
    }

    public function test_tautan_cepat_hari_ini_dan_besok(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('tanggal=2026-12-31', false)
            ->assertSee('tanggal=2027-01-01', false)
            ->assertSee('>Hari ini</a>', false)
            ->assertSee('>Besok</a>', false);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard', ['tanggal' => '2026-12-31']))
            ->assertOk()
            ->assertViewHas('tanggal', fn ($t) => $t->toDateString() === '2026-12-31');
    }

    /** @return array<string, array{0: string}> */
    public static function tanggalTidakValid(): array
    {
        return [
            'tanggal tidak ada di kalender' => ['2027-02-31'],
            'teks biasa' => ['abc'],
            'tanpa nol di depan' => ['2027-1-1'],
            'terlalu lampau' => ['1999-12-31'],
            'terlalu jauh' => ['2100-01-01'],
        ];
    }

    #[DataProvider('tanggalTidakValid')]
    public function test_tanggal_tidak_valid_memakai_tanggal_bawaan_dengan_pesan(string $tanggal): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard', ['tanggal' => $tanggal]))
            ->assertOk()
            ->assertSee('Tanggal tidak valid. Pilih tanggal dari kalender.')
            ->assertViewHas('tanggal', fn ($t) => $t->toDateString() === '2027-01-01');
    }

    public function test_parameter_tanggal_berbentuk_array_tidak_menyebabkan_error(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin?tanggal[]=a&tanggal[]=b')
            ->assertOk()
            ->assertSee('Tanggal tidak valid. Pilih tanggal dari kalender.');
    }

    public function test_parameter_tanggal_kosong_memakai_tanggal_bawaan(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin?tanggal=')
            ->assertOk()
            ->assertDontSee('Tanggal tidak valid')
            ->assertViewHas('tanggal', fn ($t) => $t->toDateString() === '2027-01-01');
    }

    public function test_nama_menu_di_rekap_di_escape(): void
    {
        $menu = Menu::factory()->create(['nama' => '<script>alert(1)</script>']);

        $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$menu, 1]]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_dashboard_tidak_menjalankan_query_berulang(): void
    {
        foreach (Menu::factory()->count(5)->create() as $menu) {
            $this->pesanan(Pesanan::DIPROSES, '2027-01-01', [[$menu, 2]]);
        }

        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();

        $this->assertLessThanOrEqual(8, count(DB::getQueryLog()));
    }
}