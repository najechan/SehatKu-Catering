<?php

namespace App\Http\Controllers;

use App\Http\Requests\HitungKaloriRequest;
use App\Models\Menu;
use App\Services\KalkulatorKalori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class KalkulatorController extends Controller
{
    public function index(Request $request, KalkulatorKalori $kalkulator): View
    {
        $input = $request->session()->get('kalkulator');
        $hasil = null;
        $rentang = null;
        $labelTujuan = null;
        $rekomendasi = collect();

        if (is_array($input)) {
            try {
                $hasil = $kalkulator->hitung(
                    (string) ($input['jenis_kelamin'] ?? ''),
                    (int) ($input['usia'] ?? 0),
                    (float) ($input['berat'] ?? 0),
                    (float) ($input['tinggi'] ?? 0),
                    (string) ($input['aktivitas'] ?? ''),
                    (string) ($input['tujuan'] ?? ''),
                );
            } catch (InvalidArgumentException) {
                // Data sesi rusak: buang dan tampilkan form kosong.
                $request->session()->forget('kalkulator');
                $input = null;
            }
        }

        if ($hasil !== null) {
            $rentang = KalkulatorKalori::rentangMenu($hasil->targetPerMakan);
            $labelTujuan = KalkulatorKalori::TUJUAN[$input['tujuan']]['label'];

            $rekomendasi = Menu::aktif()
                ->whereBetween('kalori', $rentang)
                ->orderBy('nama')
                ->get();
        }

        return view('kalkulator.index', compact('input', 'hasil', 'rentang', 'labelTujuan', 'rekomendasi'));
    }

    public function hitung(HitungKaloriRequest $request): RedirectResponse
    {
        $request->session()->put('kalkulator', $request->validated());

        return redirect()->route('kalkulator.index');
    }
}