<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyimpan dan menghapus menu beserta fotonya.
 * Berkas lama baru dihapus setelah database berhasil; jika gagal, berkas baru dibersihkan.
 */
class PengelolaMenu
{
    private const DISK = 'public';

    private const FOLDER = 'menu';

    /**
     * @param array<string, mixed> $atribut
     * @param list<UploadedFile> $galeriBaru
     * @param list<int> $hapusFotoIds
     */
    public function simpan(
        ?Menu $menu,
        array $atribut,
        ?UploadedFile $fotoUtama,
        array $galeriBaru,
        array $hapusFotoIds,
        bool $hapusFotoUtama,
    ): Menu {
        $disk = Storage::disk(self::DISK);
        $baru = [];
        $hapusNanti = [];

        try {
            $hasil = DB::transaction(function () use (
                $menu, $atribut, $fotoUtama, $galeriBaru, $hapusFotoIds, $hapusFotoUtama, &$baru, &$hapusNanti
            ) {
                $menu ??= new Menu();

                if ($fotoUtama !== null) {
                    $path = $fotoUtama->store(self::FOLDER, self::DISK);
                    $baru[] = $path;

                    if ($menu->foto_utama) {
                        $hapusNanti[] = $menu->foto_utama;
                    }

                    $atribut['foto_utama'] = $path;
                } elseif ($hapusFotoUtama && $menu->foto_utama) {
                    $hapusNanti[] = $menu->foto_utama;
                    $atribut['foto_utama'] = null;
                }

                $menu->fill($atribut)->save();

                // Hanya foto milik menu ini yang bisa dihapus.
                if ($hapusFotoIds !== []) {
                    foreach ($menu->foto()->whereIn('id', $hapusFotoIds)->get() as $foto) {
                        $hapusNanti[] = $foto->path;
                        $foto->delete();
                    }
                }

                foreach ($galeriBaru as $berkas) {
                    $path = $berkas->store(self::FOLDER, self::DISK);
                    $baru[] = $path;
                    $menu->foto()->create(['path' => $path]);
                }

                return $menu;
            });
        } catch (Throwable $e) {
            $disk->delete($baru);

            throw $e;
        }

        $disk->delete($hapusNanti);

        return $hasil;
    }

    public function hapus(Menu $menu): void
    {
        $berkas = $menu->foto()->pluck('path')->all();

        if ($menu->foto_utama) {
            $berkas[] = $menu->foto_utama;
        }

        DB::transaction(function () use ($menu) {
            $menu->foto()->delete();
            $menu->delete();
        });

        Storage::disk(self::DISK)->delete($berkas);
    }
}