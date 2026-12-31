<?php

namespace App\Http\Requests\Admin;

use App\Models\Kategori;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // null saat menambah; model yang sedang diubah saat memperbarui.
        $sedangDiubah = $this->route('kategori');

        return [
            'nama' => [
                'bail', 'required', 'string', 'min:2', 'max:100',
                function (string $atribut, mixed $nilai, Closure $gagal) use ($sedangDiubah) {
                    $slug = Kategori::buatSlug($nilai);

                    if ($slug === '') {
                        $gagal('Nama kategori harus memuat huruf atau angka.');

                        return;
                    }

                    if (mb_strlen($slug) > 120) {
                        $gagal('Nama kategori terlalu panjang.');

                        return;
                    }

                    $sudahAda = Kategori::where('slug', $slug)
                        ->when(
                            $sedangDiubah instanceof Kategori,
                            fn ($query) => $query->whereKeyNot($sedangDiubah->getKey())
                        )
                        ->exists();

                    if ($sudahAda) {
                        $gagal('Sudah ada kategori dengan nama yang sama atau serupa.');
                    }
                },
            ],
        ];
    }
}