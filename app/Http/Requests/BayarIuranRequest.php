<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BayarIuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'penduduk_id' => ['required', 'exists:penduduk,id'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2099'],
            'bulan' => ['required', 'array', 'min:1'],
            'bulan.*' => ['integer', 'between:1,12'],
            'metode_pembayaran' => ['required', 'in:Tunai,Transfer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'penduduk_id.required' => 'Warga wajib dipilih.',
            'bulan.required' => 'Pilih minimal satu bulan yang akan dibayar.',
            'bulan.min' => 'Pilih minimal satu bulan yang akan dibayar.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
        ];
    }
}
