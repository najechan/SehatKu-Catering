<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RekapDapur;
use App\Services\StatistikDashboard;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StatistikDashboard $statistik, RekapDapur $rekapDapur): View
    {
        $hariIni = now()->startOfDay();
        $besok = $hariIni->copy()->addDay();

        $pesan = 'Tanggal tidak valid. Pilih tanggal dari kalender.';

        $validator = Validator::make(
            ['tanggal' => $request->query('tanggal')],
            ['tanggal' => ['nullable', 'string', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01']],
            [
                'tanggal.string' => $pesan,
                'tanggal.date_format' => $pesan,
                'tanggal.after' => $pesan,
                'tanggal.before' => $pesan,
            ]
        );

        // Tanggal bawaan: besok. Input yang tidak valid tidak menyebabkan error halaman.
        $tanggal = $besok;
        $galatTanggal = null;

        if ($validator->fails()) {
            $galatTanggal = $validator->errors()->first('tanggal');
        } elseif (filled($validator->validated()['tanggal'] ?? null)) {
            $tanggal = Carbon::createFromFormat('!Y-m-d', $validator->validated()['tanggal']);
        }

        return view('admin.dashboard', [
            'pengguna' => $request->user(),
            'kartu' => $statistik->hitung(),
            'rekap' => $rekapDapur->untukTanggal($tanggal),
            'tanggal' => $tanggal,
            'hariIni' => $hariIni,
            'besok' => $besok,
            'galatTanggal' => $galatTanggal,
        ]);
    }
}