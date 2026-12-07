<?php

namespace App\Http\Requests;

use App\Models\Pesanan;
use App\Support\NomorHp;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nomor = $this->input('no_hp');

        if (is_string($nomor)) {
            $this->merge(['no_hp' => NomorHp::normalisasi($nomor)]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_pemesan' => ['required', 'string', 'min:3', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:/^08[1-9]\d{7,10}$/'],
            'alamat' => ['required', 'string', 'min:10', 'max:500'],
            'tanggal_antar' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' . Pesanan::tanggalAntarPalingCepat()->toDateString(),
                'before_or_equal:' . Pesanan::tanggalAntarPalingLambat()->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP harus berupa nomor seluler Indonesia, misalnya 081234567890.',
            'tanggal_antar.after_or_equal' => 'Tanggal antar paling cepat '
                . Pesanan::tanggalAntarPalingCepat()->translatedFormat('j F Y') . '.',
            'tanggal_antar.before_or_equal' => 'Tanggal antar paling lambat '
                . Pesanan::tanggalAntarPalingLambat()->translatedFormat('j F Y') . '.',
        ];
    }
}