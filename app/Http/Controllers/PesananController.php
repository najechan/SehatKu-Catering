<?php

namespace App\Http\Controllers;

use App\Http\Requests\CekPesananRequest;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PesananController extends Controller
{
    private const KUNCI_TERVERIFIKASI = 'pesanan_dicek';

    public function berhasil(Request $request): View|RedirectResponse
    {
        $kode = $request->session()->get('pesanan_terakhir');

        $pesanan = is_string($kode)
            ? Pesanan::where('kode_pesanan', $kode)->with('detail.menu')->first()
            : null;

        if ($pesanan === null) {
            return redirect()->route('beranda');
        }

        $linkWhatsApp = 'https://wa.me/' . config('sehatku.whatsapp')
            . '?text=' . rawurlencode($pesanan->ringkasanWhatsApp());

        return view('pesanan.berhasil', compact('pesanan', 'linkWhatsApp'));
    }

    public function cek(Request $request): View
    {
        $pesanan = $this->pesananTerverifikasi($request);
        $kodeAwal = $request->session()->get('pesanan_terakhir');

        return view('pesanan.cek', [
            'pesanan' => $pesanan,
            'kodeAwal' => is_string($kodeAwal) ? $kodeAwal : '',
        ]);
    }

    public function verifikasi(CekPesananRequest $request): RedirectResponse
    {
        $pesanan = Pesanan::where('kode_pesanan', $request->validated('kode_pesanan'))->first();

        // Perbandingan tetap dijalankan walau kode tidak ada, dan pesan galatnya sama,
        // supaya orang tidak bisa mengetahui kode mana yang valid.
        $digitBenar = $pesanan !== null ? substr($pesanan->no_hp, -4) : '0000';
        $cocok = hash_equals($digitBenar, $request->validated('empat_digit_hp')) && $pesanan !== null;

        if (! $cocok) {
            return back()
                ->withInput($request->only('kode_pesanan'))
                ->with('galat', 'Kode pesanan atau 4 digit terakhir nomor HP tidak cocok.');
        }

        $request->session()->put(self::KUNCI_TERVERIFIKASI, $pesanan->kode_pesanan);

        return redirect()->route('pesanan.cek');
    }

    public function unggahBukti(Request $request): RedirectResponse
    {
        $pesanan = $this->pesananTerverifikasi($request);

        if ($pesanan === null) {
            return redirect()->route('pesanan.cek')
                ->with('galat', 'Cek pesanan Anda terlebih dahulu sebelum mengunggah bukti bayar.');
        }

        // Pastikan formulir berasal dari pesanan yang sedang ditampilkan.
        if ($request->input('kode_pesanan') !== $pesanan->kode_pesanan) {
            return redirect()->route('pesanan.cek')
                ->with('galat', 'Data tidak sesuai dengan pesanan yang sedang dicek. Silakan ulangi.');
        }

        if (! $pesanan->bisaUnggahBukti()) {
            return redirect()->route('pesanan.cek')
                ->with('galat', 'Bukti bayar hanya bisa diunggah selama pesanan menunggu pembayaran.');
        }

        $maksKb = (int) config('sehatku.maks_bukti_kb');
        $maksMb = intdiv($maksKb, 1024);

        $request->validate([
            'bukti_bayar' => [
                'required', 'file', 'image', 'mimes:jpg,jpeg,png', "max:{$maksKb}",
                'dimensions:max_width=8000,max_height=8000',
            ],
        ], [
            'bukti_bayar.required' => 'Pilih berkas bukti bayar terlebih dahulu.',
            'bukti_bayar.image' => 'Bukti bayar harus berupa gambar JPG atau PNG.',
            'bukti_bayar.mimes' => 'Bukti bayar harus berupa gambar JPG atau PNG.',
            'bukti_bayar.max' => "Ukuran bukti bayar maksimal {$maksMb} MB.",
            'bukti_bayar.uploaded' => "Berkas gagal diunggah. Pastikan ukurannya tidak lebih dari {$maksMb} MB.",
        ]);

        // Disimpan di disk privat dengan nama acak; tidak bisa dibuka lewat URL.
        $lama = $pesanan->bukti_bayar;
        $baru = $request->file('bukti_bayar')->store('bukti-bayar', 'local');

        $pesanan->update(['bukti_bayar' => $baru]);

        if ($lama !== null) {
            Storage::disk('local')->delete($lama);
        }

        return redirect()->route('pesanan.cek')
            ->with('sukses', 'Bukti bayar berhasil diunggah. Pemilik usaha akan memeriksanya.');
    }

    /** Pesanan yang sudah lolos verifikasi di session ini, atau null. */
    private function pesananTerverifikasi(Request $request): ?Pesanan
    {
        $kode = $request->session()->get(self::KUNCI_TERVERIFIKASI);

        $pesanan = is_string($kode)
            ? Pesanan::where('kode_pesanan', $kode)->with('detail.menu')->first()
            : null;

        if ($pesanan === null) {
            $request->session()->forget(self::KUNCI_TERVERIFIKASI);
        }

        return $pesanan;
    }
}