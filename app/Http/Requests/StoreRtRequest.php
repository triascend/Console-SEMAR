<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama_rt' => ['required', 'string', 'max:50'],
            'nomor_rt' => ['required', 'string', 'max:10'],
            'nomor_rw' => ['required', 'string', 'max:10'],
            'nama_lingkungan' => ['required', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:rts,slug'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'status_aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'modules' => ['nullable', 'array'],

            // Akun Ketua RT Pertama
            'ketua_name' => ['required', 'string', 'max:100'],
            'ketua_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'ketua_no_hp' => ['nullable', 'string', 'max:20'],
            'ketua_password' => ['required', 'string', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_rt.required' => 'Nama RT wajib diisi (contoh: RT 15).',
            'nomor_rt.required' => 'Nomor RT wajib diisi.',
            'nomor_rw.required' => 'Nomor RW wajib diisi.',
            'nama_lingkungan.required' => 'Nama lingkungan atau perumahan wajib diisi.',
            'slug.required' => 'Slug URL portal wajib diisi.',
            'slug.unique' => 'Slug URL ini sudah digunakan oleh RT lain.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'ketua_name.required' => 'Nama lengkap Ketua RT wajib diisi.',
            'ketua_email.required' => 'Email login Ketua RT wajib diisi.',
            'ketua_email.unique' => 'Email ini sudah terdaftar dalam sistem.',
            'ketua_password.required' => 'Password awal Ketua RT wajib diisi.',
            'ketua_password.min' => 'Password minimal 6 karakter.',
        ];
    }
}
