<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembuatPesanan
{
    /**
     * Simpan pesanan beserta detailnya dalam satu transaksi.
     * Harga dan kalori disalin (snapshot) dari menu saat ini.
     *
     * @param array{nama_pemesan: string, no_hp: string, alamat: string, tanggal_antar: string} $data
     */
    public function buat(array $data, RincianKeranjang $rincian): Pesanan
    {
        return DB::transaction(function () use ($data, $rincian) {
            $pesanan = Pesanan::create([
                // Kode sementara; kode final diturunkan dari id di bawah.
                'kode_pesanan' => 'TMP-' . Str::random(12),
                'nama_pemesan' => $data['nama_pemesan'],
                'no_hp' => $data['no_hp'],
                'alamat' => $data['alamat'],
                'tanggal_antar' => $data['tanggal_antar'],
                'total_harga' => $rincian->totalHarga,
                'total_kalori' => $rincian->totalKalori,
                'status' => Pesanan::MENUNGGU_PEMBAYARAN,
            ]);

            $pesanan->update([
                'kode_pesanan' => 'CTR-' . str_pad((string) $pesanan->id, 4, '0', STR_PAD_LEFT),
            ]);

            foreach ($rincian->baris as $baris) {
                $pesanan->detail()->create([
                    'menu_id' => $baris->menu->id,
                    'jumlah' => $baris->jumlah,
                    'harga_satuan' => $baris->menu->harga,
                    'kalori_satuan' => $baris->menu->kalori,
                    'subtotal' => $baris->subtotalHarga,
                ]);
            }

            return $pesanan;
        });
    }
}