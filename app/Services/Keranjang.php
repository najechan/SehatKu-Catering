<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja di session. Yang disimpan hanya [menu_id => jumlah];
 * harga dan kalori selalu dibaca dari database.
 */
class Keranjang
{
    public const KUNCI = 'keranjang';

    /** @return array<int, int> menu_id => jumlah */
    public function isi(): array
    {
        $isi = session(self::KUNCI, []);

        if (! is_array($isi)) {
            return [];
        }

        $bersih = [];
        foreach ($isi as $menuId => $jumlah) {
            if ((int) $menuId > 0 && (int) $jumlah > 0) {
                $bersih[(int) $menuId] = (int) $jumlah;
            }
        }

        return $bersih;
    }

    public static function maksPorsi(): int
    {
        return (int) config('sehatku.maks_porsi_per_menu');
    }

    /** Tambah jumlah menu; hasilnya dibatasi maksimal per menu. Mengembalikan jumlah akhir. */
    public function tambah(int $menuId, int $jumlah): int
    {
        $isi = $this->isi();
        $akhir = min(self::maksPorsi(), ($isi[$menuId] ?? 0) + $jumlah);

        $isi[$menuId] = $akhir;
        session([self::KUNCI => $isi]);

        return $akhir;
    }

    /** Ubah jumlah menu yang sudah ada di keranjang. False jika menu itu belum ada. */
    public function ubah(int $menuId, int $jumlah): bool
    {
        $isi = $this->isi();

        if (! isset($isi[$menuId])) {
            return false;
        }

        $isi[$menuId] = min(self::maksPorsi(), $jumlah);
        session([self::KUNCI => $isi]);

        return true;
    }

    public function hapus(int $menuId): void
    {
        $isi = $this->isi();
        unset($isi[$menuId]);

        session([self::KUNCI => $isi]);
    }

    public function kosongkan(): void
    {
        session()->forget(self::KUNCI);
    }

    /** Rincian untuk ditampilkan; menu yang sudah tidak aktif dibuang dari keranjang. */
    public function rincian(): RincianKeranjang
    {
        $isi = $this->isi();

        if ($isi === []) {
            return new RincianKeranjang(new Collection(), 0, 0, 0);
        }

        $daftarMenu = Menu::aktif()->whereIn('id', array_keys($isi))->get()->keyBy('id');

        $baris = new Collection();
        $bersih = [];

        foreach ($isi as $menuId => $jumlah) {
            $menu = $daftarMenu->get($menuId);

            if ($menu === null) {
                continue;
            }

            $baris->push(new BarisKeranjang($menu, $jumlah, $menu->harga * $jumlah, $menu->kalori * $jumlah));
            $bersih[$menuId] = $jumlah;
        }

        $dihapus = count($isi) - count($bersih);

        if ($dihapus > 0) {
            session([self::KUNCI => $bersih]);
        }

        return new RincianKeranjang(
            baris: $baris,
            totalHarga: $baris->sum('subtotalHarga'),
            totalKalori: $baris->sum('subtotalKalori'),
            totalPorsi: $baris->sum('jumlah'),
            menuDihapus: $dihapus,
        );
    }
}