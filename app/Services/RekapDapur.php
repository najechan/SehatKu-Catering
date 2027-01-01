<?php

namespace App\Services;

use App\Models\Pesanan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Rekap kebutuhan menu per tanggal antar, sebagai dasar perencanaan bahan. */
class RekapDapur
{
    public function untukTanggal(CarbonInterface $tanggal): HasilRekap
    {
        $hari = $tanggal->toDateString();

        // whereDate dipakai agar cocok untuk kolom DATE (MySQL) maupun teks tanggal (SQLite di tes).
        $baris = DB::table('detail_pesanan')
            ->join('pesanan', 'pesanan.id', '=', 'detail_pesanan.pesanan_id')
            ->join('menu', 'menu.id', '=', 'detail_pesanan.menu_id')
            ->whereDate('pesanan.tanggal_antar', $hari)
            ->whereIn('pesanan.status', Pesanan::STATUS_UNTUK_REKAP)
            ->groupBy('detail_pesanan.menu_id', 'menu.nama')
            ->orderByRaw('SUM(detail_pesanan.jumlah) DESC')
            ->orderBy('menu.nama')
            ->selectRaw('menu.nama as nama, SUM(detail_pesanan.jumlah) as porsi, COUNT(DISTINCT detail_pesanan.pesanan_id) as jumlah_pesanan')
            ->get()
            ->map(fn ($b) => (object) [
                'nama' => $b->nama,
                'porsi' => (int) $b->porsi,
                'jumlah_pesanan' => (int) $b->jumlah_pesanan,
            ]);

        $totalPesanan = DB::table('pesanan')
            ->whereDate('tanggal_antar', $hari)
            ->whereIn('status', Pesanan::STATUS_UNTUK_REKAP)
            ->count();

        $menunggu = DB::table('pesanan')
            ->whereDate('tanggal_antar', $hari)
            ->where('status', Pesanan::MENUNGGU_PEMBAYARAN)
            ->count();

        return new HasilRekap($baris, (int) $baris->sum('porsi'), $totalPesanan, $menunggu);
    }
}