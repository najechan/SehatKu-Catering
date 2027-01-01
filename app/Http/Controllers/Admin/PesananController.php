<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UbahStatusPesananRequest;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesananController extends Controller
{
    public function index(Request $request): View
    {
        $kata = $this->teks($request->query('q'), 100);
        $status = $this->teks($request->query('status'), 30);

        if (! array_key_exists($status, Pesanan::DAFTAR_STATUS)) {
            $status = '';
        }

        $daftarPesanan = Pesanan::cari($kata)
            ->berstatus($status)
            ->orderByDesc('id')
            ->paginate((int) config('sehatku.pesanan_per_halaman'))
            ->withQueryString();

        return view('admin.pesanan.index', compact('daftarPesanan', 'kata', 'status'));
    }

    public function show(Pesanan $pesanan): View
    {
        $pesanan->load('detail.menu');

        return view('admin.pesanan.show', compact('pesanan'));
    }

    /** Menyajikan bukti bayar dari disk privat. Hanya bisa dibuka admin yang sudah login. */
    public function bukti(Pesanan $pesanan): StreamedResponse
    {
        $path = $pesanan->bukti_bayar;
        $disk = Storage::disk('local');

        abort_unless(
            is_string($path)
                && str_starts_with($path, 'bukti-bayar/')
                && ! str_contains($path, '..')
                && $disk->exists($path),
            404
        );

        return $disk->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    public function ubahStatus(UbahStatusPesananRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $tujuan = $request->validated('status');

        // Pembayaran harus terbukti sebelum diproses, kecuali admin menyatakan sudah dikonfirmasi di luar sistem.
        if ($pesanan->status === Pesanan::MENUNGGU_PEMBAYARAN
            && $tujuan === Pesanan::DIPROSES
            && $pesanan->bukti_bayar === null
            && ! $request->boolean('tanpa_bukti')) {
            return redirect()->route('admin.pesanan.show', $pesanan)->with(
                'galat',
                'Pelanggan belum mengunggah bukti bayar. Centang "Pembayaran sudah dikonfirmasi di luar sistem" '
                . 'jika pembayarannya sudah Anda terima lewat cara lain.'
            );
        }

        // Update bersyarat: hanya berhasil jika status di database masih sama.
        $berubah = Pesanan::whereKey($pesanan->id)
            ->where('status', $pesanan->status)
            ->update(['status' => $tujuan]);

        if ($berubah === 0) {
            return redirect()->route('admin.pesanan.show', $pesanan)->with(
                'galat',
                'Status pesanan baru saja diubah di tempat lain. Periksa status terbaru, lalu coba lagi.'
            );
        }

        $label = Pesanan::DAFTAR_STATUS[$tujuan];

        return redirect()->route('admin.pesanan.show', $pesanan)
            ->with('sukses', "Status pesanan {$pesanan->kode_pesanan} diubah menjadi {$label}.");
    }

    /** Ambil input query sebagai teks aman; parameter array atau kosong menjadi ''. */
    private function teks(mixed $nilai, int $maks): string
    {
        return is_string($nilai) ? trim(mb_substr($nilai, 0, $maks)) : '';
    }
}