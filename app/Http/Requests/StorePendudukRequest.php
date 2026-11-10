<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePendudukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('blok_rumah') && ! $this->filled('alamat_rumah')) {
            $this->merge(['alamat_rumah' => $this->input('blok_rumah')]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'status_warga' => ['required', 'string', 'in:Lokal,Pendatang'],
            'alamat_rumah' => ['required_without:blok_rumah', 'nullable', 'string', 'max:255'],
            'blok_rumah' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap warga wajib diisi.',
            'status_warga.required' => 'Status warga wajib dipilih.',
            'alamat_rumah.required_without' => 'Alamat rumah wajib diisi.',
            'blok_rumah.required' => 'Alamat rumah wajib diisi.',
        ];
    }
}
