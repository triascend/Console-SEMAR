<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePendudukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'status_warga' => ['required', 'string', 'in:Lokal,Pendatang'],
            'blok_rumah' => ['required', 'string', 'max:20'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap warga wajib diisi.',
            'status_warga.required' => 'Status warga wajib dipilih.',
            'blok_rumah.required' => 'Nomor blok rumah wajib diisi.',
        ];
    }
}
