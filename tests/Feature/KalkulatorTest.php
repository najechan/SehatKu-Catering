<?php

namespace Tests\Feature;

use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KalkulatorTest extends TestCase
{
    use RefreshDatabase;

    /** Data prototipe: perempuan 21 th, 55 kg, 160 cm, aktivitas ringan, menjaga berat badan. */
    private function dataPrototipe(array $ubah = []): array
    {
        return array_merge([
            'jenis_kelamin' => 'perempuan',
            'usia' => '21',
            'berat' => '55',
            'tinggi' => '160',
            'aktivitas' => 'ringan',
            'tujuan' => 'jaga',
        ], $ubah);
    }

    public function test_halaman_kalkulator_menampilkan_form_dan_disclaimer(): void
    {
        $this->get(route('kalkulator.index'))
            ->assertOk()
            ->assertSee('Kalkulator kalori')
            ->assertSee('bukan saran medis');
    }

    public function test_hitung_menyimpan_input_lalu_mengalihkan_ke_halaman_kalkulator(): void
    {
        $this->post(route('kalkulator.hitung'), $this->dataPrototipe())
            ->assertRedirect(route('kalkulator.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('kalkulator.usia', '21');
    }

    public function test_hasil_sesuai_prototipe(): void
    {
        $this->withSession(['kalkulator' => $this->dataPrototipe()])
            ->get(route('kalkulator.index'))
            ->assertOk()
            ->assertSee('1.284')
            ->assertSee('1.766')
            ->assertSee('590')
            ->assertSee('Menjaga berat badan');
    }

    public function test_rekomendasi_hanya_menu_aktif_dalam_rentang_kalori(): void
    {
        Menu::factory()->create(['nama' => 'Ayam Quinoa', 'kalori' => 380]);
        Menu::factory()->create(['nama' => 'Nasi Merah', 'kalori' => 450]);
        Menu::factory()->create(['nama' => 'Tortilla Udang', 'kalori' => 360]);
        Menu::factory()->create(['nama' => 'Salad Ringan', 'kalori' => 320]);
        Menu::factory()->create(['nama' => 'Porsi Jumbo', 'kalori' => 700]);
        Menu::factory()->nonaktif()->create(['nama' => 'Menu Nonaktif', 'kalori' => 400]);

        $this->withSession(['kalkulator' => $this->dataPrototipe()])
            ->get(route('kalkulator.index'))
            ->assertOk()
            ->assertSee('354')
            ->assertSee('649')
            ->assertSee('Ayam Quinoa')
            ->assertSee('Nasi Merah')
            ->assertSee('Tortilla Udang')
            ->assertDontSee('Salad Ringan')
            ->assertDontSee('Porsi Jumbo')
            ->assertDontSee('Menu Nonaktif');
    }

    public function test_pesan_jika_tidak_ada_menu_yang_cocok(): void
    {
        $this->withSession(['kalkulator' => $this->dataPrototipe()])
            ->get(route('kalkulator.index'))
            ->assertOk()
            ->assertSee('Belum ada menu yang cocok');
    }

    public function test_input_tidak_valid_ditolak(): void
    {
        $this->from(route('kalkulator.index'))
            ->post(route('kalkulator.hitung'), $this->dataPrototipe([
                'jenis_kelamin' => 'lainnya',
                'usia' => '5',
                'berat' => 'abc',
                'tinggi' => '',
                'aktivitas' => 'tidak-ada',
                'tujuan' => 'tidak-ada',
            ]))
            ->assertRedirect(route('kalkulator.index'))
            ->assertSessionHasErrors(['jenis_kelamin', 'usia', 'berat', 'tinggi', 'aktivitas', 'tujuan'])
            ->assertSessionMissing('kalkulator');
    }

    public function test_desimal_dengan_koma_diterima(): void
    {
        $this->post(route('kalkulator.hitung'), $this->dataPrototipe(['berat' => '55,5', 'tinggi' => '160,5']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('kalkulator.berat', '55.5')
            ->assertSessionHas('kalkulator.tinggi', '160.5');
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function nilaiDiLuarBatas(): array
    {
        return [
            'usia 14' => ['usia', '14'],
            'usia 81' => ['usia', '81'],
            'berat 29' => ['berat', '29'],
            'berat 251' => ['berat', '251'],
            'tinggi 119' => ['tinggi', '119'],
            'tinggi 231' => ['tinggi', '231'],
        ];
    }

    #[DataProvider('nilaiDiLuarBatas')]
    public function test_nilai_di_luar_batas_ditolak(string $kolom, string $nilai): void
    {
        $this->post(route('kalkulator.hitung'), $this->dataPrototipe([$kolom => $nilai]))
            ->assertSessionHasErrors($kolom);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function nilaiTepi(): array
    {
        return [
            'usia 15' => ['usia', '15'],
            'usia 80' => ['usia', '80'],
            'berat 30' => ['berat', '30'],
            'berat 250' => ['berat', '250'],
            'tinggi 120' => ['tinggi', '120'],
            'tinggi 230' => ['tinggi', '230'],
        ];
    }

    #[DataProvider('nilaiTepi')]
    public function test_nilai_tepi_diterima(string $kolom, string $nilai): void
    {
        $this->post(route('kalkulator.hitung'), $this->dataPrototipe([$kolom => $nilai]))
            ->assertSessionHasNoErrors();
    }

    public function test_data_sesi_rusak_tidak_membuat_halaman_error(): void
    {
        $this->withSession(['kalkulator' => ['jenis_kelamin' => 'x', 'usia' => '0']])
            ->get(route('kalkulator.index'))
            ->assertOk()
            ->assertSessionMissing('kalkulator');
    }
}