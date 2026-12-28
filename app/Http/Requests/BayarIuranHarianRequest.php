<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BayarIuranHarianRequest extends FormRequest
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
            'bulan' => ['required', 'integer', 'between:1,12'],
            'hari' => ['required', 'array', 'min:1'],
            'hari.*' => ['integer', 'between:1,31'],
            'metode_pembayaran' => ['required', 'in:Tunai,Transfer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'penduduk_id.required' => 'Warga wajib dipilih.',
            'bulan.required' => 'Bulan iuran harian wajib dipilih.',
            'hari.required' => 'Pilih minimal satu tanggal yang akan dibayar.',
            'hari.min' => 'Pilih minimal satu tanggal yang akan dibayar.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
        ];
    }
}
