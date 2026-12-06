<?php

namespace App\Http\Requests;

use App\Services\KalkulatorKalori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HitungKaloriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Pengguna Indonesia terbiasa menulis desimal dengan koma: "55,5".
        foreach (['berat', 'tinggi'] as $kolom) {
            $nilai = $this->input($kolom);

            if (is_string($nilai)) {
                $this->merge([$kolom => str_replace(',', '.', trim($nilai))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'jenis_kelamin' => ['required', Rule::in(array_keys(KalkulatorKalori::JENIS_KELAMIN))],
            'usia' => ['required', 'integer', 'between:15,80'],
            'berat' => ['required', 'numeric', 'between:30,250'],
            'tinggi' => ['required', 'numeric', 'between:120,230'],
            'aktivitas' => ['required', Rule::in(array_keys(KalkulatorKalori::AKTIVITAS))],
            'tujuan' => ['required', Rule::in(array_keys(KalkulatorKalori::TUJUAN))],
        ];
    }
}