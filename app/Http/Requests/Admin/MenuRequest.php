<?php

namespace App\Http\Requests\Admin;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Desimal dengan koma ("9,5") diterima.
        foreach (['protein', 'karbohidrat', 'lemak'] as $kolom) {
            $nilai = $this->input($kolom);

            if (is_string($nilai)) {
                $this->merge([$kolom => str_replace(',', '.', trim($nilai))]);
            }
        }
    }

    public function rules(): array
    {
        $menu = $this->route('menu');
        $maksFoto = (int) config('sehatku.maks_foto_kb');
        $maksGaleri = (int) config('sehatku.maks_galeri');

        $aturanFoto = [
            'file', 'image', 'mimes:jpg,jpeg,png', "max:{$maksFoto}",
            'dimensions:max_width=8000,max_height=8000',
        ];

        return [
            'kategori_id' => ['required', 'integer', Rule::exists('kategori', 'id')],
            'nama' => [
                'required', 'string', 'min:3', 'max:150',
                Rule::unique('menu', 'nama')->ignore($menu instanceof Menu ? $menu->id : null),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'integer', 'between:1000,1000000'],
            'kalori' => ['required', 'integer', 'between:1,3000'],
            'protein' => ['required', 'numeric', 'between:0,300', 'decimal:0,1'],
            'karbohidrat' => ['required', 'numeric', 'between:0,300', 'decimal:0,1'],
            'lemak' => ['required', 'numeric', 'between:0,300', 'decimal:0,1'],
            'is_active' => ['nullable', 'boolean'],
            'is_unggulan' => ['nullable', 'boolean'],
            'foto_utama' => ['nullable', ...$aturanFoto],
            'hapus_foto_utama' => ['nullable', 'boolean'],
            'galeri' => ['nullable', 'array', "max:{$maksGaleri}"],
            'galeri.*' => $aturanFoto,
            'hapus_foto' => ['nullable', 'array'],
            'hapus_foto.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        $mb = intdiv((int) config('sehatku.maks_foto_kb'), 1024);

        return [
            'foto_utama.image' => 'Foto utama harus berupa gambar JPG atau PNG.',
            'foto_utama.mimes' => 'Foto utama harus berupa gambar JPG atau PNG.',
            'foto_utama.max' => "Ukuran foto utama maksimal {$mb} MB.",
            'foto_utama.uploaded' => "Foto utama gagal diunggah. Pastikan ukurannya tidak lebih dari {$mb} MB.",
            'galeri.max' => 'Galeri maksimal :max foto.',
            'galeri.*.image' => 'Setiap foto galeri harus berupa gambar JPG atau PNG.',
            'galeri.*.mimes' => 'Setiap foto galeri harus berupa gambar JPG atau PNG.',
            'galeri.*.max' => "Ukuran setiap foto galeri maksimal {$mb} MB.",
            'galeri.*.uploaded' => "Foto galeri gagal diunggah. Pastikan ukurannya tidak lebih dari {$mb} MB.",
        ];
    }

    /** Total galeri setelah perubahan (yang ada, dikurangi yang dihapus, ditambah yang baru) tidak boleh melebihi batas. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $menu = $this->route('menu');
            $maks = (int) config('sehatku.maks_galeri');

            $ada = $menu instanceof Menu ? $menu->foto()->count() : 0;
            $dihapus = $menu instanceof Menu && $this->hapusFotoIds() !== []
                ? $menu->foto()->whereIn('id', $this->hapusFotoIds())->count()
                : 0;
            $baru = count($this->galeriBaru());

            if ($ada - $dihapus + $baru > $maks) {
                $validator->errors()->add(
                    'galeri',
                    "Galeri maksimal {$maks} foto (saat ini {$ada}, dihapus {$dihapus}, ditambah {$baru})."
                );
            }
        });
    }

    /** @return array<string, mixed> */
    public function atribut(): array
    {
        $data = $this->safe()->only([
            'kategori_id', 'nama', 'deskripsi', 'harga', 'kalori', 'protein', 'karbohidrat', 'lemak',
        ]);

        $data['is_active'] = $this->boolean('is_active');
        $data['is_unggulan'] = $this->boolean('is_unggulan');

        return $data;
    }

    /** @return list<UploadedFile> */
    public function galeriBaru(): array
    {
        $berkas = $this->file('galeri', []);

        return array_values(array_filter(
            is_array($berkas) ? $berkas : [],
            fn ($b) => $b instanceof UploadedFile
        ));
    }

    /** @return list<int> */
    public function hapusFotoIds(): array
    {
        $ids = $this->input('hapus_foto', []);

        return is_array($ids)
            ? array_values(array_unique(array_filter(array_map('intval', $ids))))
            : [];
    }

    public function hapusFotoUtama(): bool
    {
        return $this->boolean('hapus_foto_utama');
    }
}