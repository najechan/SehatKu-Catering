<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Pesanan;
use Carbon\CarbonInterface;

class StatistikDashboard
{
    /**
     * Pesanan yang dibatalkan tidak dihitung pada kartu "hari ini" dan "bulan ini".
     *
     * @return array{pesananHariIni: int, menungguPembayaran: int, menuAktif: int, pesananBulanIni: int}
     */
    public function hitung(?CarbonInterface $sekarang = null): array
    {
        $sekarang ??= now();

        $tanpaBatal = fn () => Pesanan::where('status', '!=', Pesanan::DIBATALKAN);

        return [
            'pesananHariIni' => $tanpaBatal()
                ->whereBetween('created_at', [$sekarang->copy()->startOfDay(), $sekarang->copy()->endOfDay()])
                ->count(),

            'menungguPembayaran' => Pesanan::where('status', Pesanan::MENUNGGU_PEMBAYARAN)->count(),

            'menuAktif' => Menu::aktif()->count(),

            'pesananBulanIni' => $tanpaBatal()
                ->whereBetween('created_at', [$sekarang->copy()->startOfMonth(), $sekarang->copy()->endOfMonth()])
                ->count(),
        ];
    }
}