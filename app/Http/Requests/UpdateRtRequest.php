<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        $rt = $this->route('rt');
        $rtModel = $rt instanceof \App\Models\Rt ? $rt : \App\Models\Rt::find($rt);
        $rtId = $rtModel?->id ?? $rt;
        $ketuaId = $rtModel?->ketuaRt?->id;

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
            'slug' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('rts', 'slug')->ignore($rtId),
            ],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'hapus_logo' => ['nullable', 'boolean'],
            'status_aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],

            // Kredensial Ketua RT / Admin RT
            'ketua_name' => ['nullable', 'string', 'max:100'],
            'ketua_email' => [
                'nullable',
                'email',
                'max:150',
                $ketuaId ? Rule::unique('users', 'email')->ignore($ketuaId) : 'unique:users,email',
            ],
            'ketua_no_hp' => ['nullable', 'string', 'max:30'],
            'ketua_password' => ['nullable', 'string', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_rt.required' => 'Nama RT wajib diisi (contoh: RT 14).',
            'nama_rw.required' => 'Nama RW wajib diisi (contoh: RW 03).',
            'slug.required' => 'Slug URL portal wajib diisi.',
            'slug.unique' => 'Slug URL ini sudah digunakan oleh RT lain.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, strip, dan garis bawah.',
        ];
    }
}
