<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTarifIuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_tarif' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'target_warga' => ['required', 'in:Lokal,Pendatang,Semua,Khusus'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_tarif.required' => 'Nama tarif iuran wajib diisi.',
            'nominal.required' => 'Nominal tarif wajib diisi.',
            'nominal.min' => 'Nominal tarif tidak boleh bernilai negatif.',
            'target_warga.required' => 'Target kelompok warga wajib dipilih.',
        ];
    }
}
