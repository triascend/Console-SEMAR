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
            'nama_rt' => ['required', 'string', 'max:100'],
            'singkatan' => ['nullable', 'string', 'max:20'],
            'nama_rw' => ['required', 'string', 'max:50'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:20'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:rts,slug'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'status_aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'modules' => ['nullable', 'array'],

            // Akun Ketua RT Pertama
            'ketua_name' => ['required', 'string', 'max:100'],
            'ketua_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'ketua_no_hp' => ['nullable', 'string', 'max:30'],
            'ketua_password' => ['required', 'string', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_rt.required' => 'Nama RT wajib diisi (contoh: RT 14).',
            'nama_rt.max' => 'Nama RT maksimal 50 karakter.',
            'nama_rw.required' => 'Nama RW wajib diisi (contoh: RW 03).',
            'nama_rw.max' => 'Nama RW maksimal 50 karakter.',
            'slug.required' => 'Slug URL portal wajib diisi.',
            'slug.unique' => 'Slug URL ini sudah digunakan oleh RT lain. Silakan ubah slug portal.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'slug.max' => 'Slug URL maksimal 50 karakter.',
            'logo.image' => 'File logo harus berupa gambar valid.',
            'logo.mimes' => 'Format file logo harus PNG, JPG, JPEG, WEBP, atau SVG.',
            'logo.max' => 'Ukuran file logo maksimal 2MB.',
            'kelurahan.max' => 'Kelurahan maksimal 100 karakter.',
            'kecamatan.max' => 'Kecamatan maksimal 100 karakter.',
            'kabupaten_kota.max' => 'Kabupaten/Kota maksimal 100 karakter.',
            'kota.max' => 'Kota maksimal 100 karakter.',
            'provinsi.max' => 'Provinsi maksimal 100 karakter.',
            'kode_pos.max' => 'Kode pos maksimal 20 karakter.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'ketua_name.required' => 'Nama lengkap Ketua RT wajib diisi.',
            'ketua_name.max' => 'Nama lengkap Ketua RT maksimal 100 karakter.',
            'ketua_email.required' => 'Email login Ketua RT wajib diisi.',
            'ketua_email.email' => 'Format email login Ketua RT tidak valid.',
            'ketua_email.unique' => 'Email login ini sudah terdaftar dalam sistem. Gunakan email lain.',
            'ketua_email.max' => 'Email login maksimal 150 karakter.',
            'ketua_no_hp.max' => 'Nomor WhatsApp Ketua RT maksimal 30 karakter.',
            'ketua_password.required' => 'Password awal Ketua RT wajib diisi.',
            'ketua_password.min' => 'Password minimal 6 karakter.',
        ];
    }
}
