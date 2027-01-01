<?php

namespace App\Http\Requests\Admin;

use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UbahStatusPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pesanan = $this->route('pesanan');
        $diizinkan = $pesanan instanceof Pesanan ? $pesanan->statusBerikutnya() : [];

        return [
            'status_awal' => ['required', 'string'],
            'status' => ['required', 'string', Rule::in($diizinkan)],
            'tanpa_bukti' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Perubahan ke status itu tidak diizinkan dari status saat ini.',
        ];
    }

    /** Tolak jika status di database sudah berbeda dari status saat halaman dibuka. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $pesanan = $this->route('pesanan');

            if ($pesanan instanceof Pesanan
                && is_string($this->input('status_awal'))
                && $this->input('status_awal') !== $pesanan->status) {
                $validator->errors()->add(
                    'status_awal',
                    'Status pesanan sudah berubah sejak halaman ini dibuka. Muat ulang halaman, lalu coba lagi.'
                );
            }
        });
    }
}