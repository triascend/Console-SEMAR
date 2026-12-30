<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePengurusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['nullable', 'string', 'in:super_admin,admin'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:penduduk,iuran,keuangan,pengaduan,bank_sampah,laporan,pengurus'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap pengurus wajib diisi.',
            'jabatan.required' => 'Jabatan pengurus wajib dipilih/diisi.',
            'email.required' => 'Email login wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar untuk pengurus lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal berjumlah 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}
