<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CekPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $kode = $this->input('kode_pesanan');
        if (is_string($kode)) {
            $this->merge(['kode_pesanan' => mb_strtoupper(preg_replace('/\s+/', '', $kode) ?? '')]);
        }

        $digit = $this->input('empat_digit_hp');
        if (is_string($digit)) {
            $this->merge(['empat_digit_hp' => preg_replace('/\s+/', '', $digit) ?? '']);
        }
    }

    public function rules(): array
    {
        return [
            'kode_pesanan' => ['required', 'string', 'max:20'],
            'empat_digit_hp' => ['required', 'digits:4'],
        ];
    }
}