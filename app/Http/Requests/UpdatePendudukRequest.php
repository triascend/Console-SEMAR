<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePendudukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitize = function ($val) {
            return is_string($val) ? trim(strip_tags($val)) : $val;
        };

        $domisili = $this->input('alamat_domisili') ?? $this->input('alamat_rumah') ?? $this->input('blok_rumah');
        $status = $this->input('status_warga');

        if ($status === 'Lokal') {
            $status = 'Tetap';
        }

        $ktp = $this->input('alamat_ktp');
        if (! $ktp && $status === 'Tetap' && $domisili) {
            $ktp = $domisili;
        }

        $cleanData = [
            'nama_lengkap' => $sanitize($this->input('nama_lengkap')),
            'tempat_lahir' => $sanitize($this->input('tempat_lahir')),
            'pekerjaan' => $sanitize($this->input('pekerjaan')),
            'pendidikan_terakhir' => $sanitize($this->input('pendidikan_terakhir')),
            'agama' => $sanitize($this->input('agama')),
            'golongan_darah' => $sanitize($this->input('golongan_darah')),
            'hubungan_keluarga' => $sanitize($this->input('hubungan_keluarga')),
            'status_perkawinan' => $sanitize($this->input('status_perkawinan')),
            'status_warga' => $status,
            'alamat_domisili' => $sanitize($domisili),
            'alamat_rumah' => $sanitize($domisili),
            'alamat_ktp' => $sanitize($ktp),
            'nama_pemilik_hunian' => $sanitize($this->input('nama_pemilik_hunian')),
            'alasan_menetap' => $sanitize($this->input('alasan_menetap')),
            'kontak_darurat_nama' => $sanitize($this->input('kontak_darurat_nama')),
            'kontak_darurat_hubungan' => $sanitize($this->input('kontak_darurat_hubungan')),
            'kontak_darurat_hp' => $sanitize($this->input('kontak_darurat_hp')),
            'alamat_pindah' => $sanitize($this->input('alamat_pindah')),
            'catatan_mutasi' => $sanitize($this->input('catatan_mutasi')),
        ];

        $this->merge(array_filter($cleanData, fn ($v) => $v !== null));
    }

    public function rules(): array
    {
        $pendudukId = $this->route('penduduk')?->id ?? $this->route('penduduk');

        return [
            'nik' => [
                'nullable',
                'string',
                'digits:16',
                function (string $attribute, mixed $value, \Closure $fail) use ($pendudukId) {
                    if (
                        $value &&
                        \App\Models\Penduduk::withoutGlobalScopes()
                            ->whereNik((string) $value)
                            ->when($pendudukId, fn ($q) => $q->where('id', '!=', $pendudukId))
                            ->exists()
                    ) {
                        $fail('NIK ini sudah terdaftar pada warga lain.');
                    }
                },
            ],
            'no_kk' => ['nullable', 'string', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', 'string', 'in:Laki-laki,Perempuan'],
            'agama' => ['nullable', 'string', 'max:30'],
            'status_perkawinan' => ['nullable', 'string', 'max:30'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:50'],
            'golongan_darah' => ['nullable', 'string', 'max:10'],
            'hubungan_keluarga' => ['nullable', 'string', 'max:50'],
            'status_warga' => ['required', 'string', 'in:Tetap,Pendatang,Lokal'],
            'alamat_domisili' => ['required', 'string', 'max:255'],
            'alamat_ktp' => ['nullable', 'string', 'max:255'],
            'alamat_rumah' => ['nullable', 'string', 'max:255'],
            'blok_rumah' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'foto_kk' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],

            // Data Pelengkap Khusus Pendatang
            'alasan_menetap' => ['nullable', 'string', 'max:100'],
            'nama_pemilik_hunian' => ['nullable', 'string', 'max:100'],
            'no_hp_pemilik' => ['nullable', 'string', 'max:25'],
            'kontak_darurat_nama' => ['nullable', 'string', 'max:100'],
            'kontak_darurat_hubungan' => ['nullable', 'string', 'max:50'],
            'kontak_darurat_hp' => ['nullable', 'string', 'max:25'],
            'tanggal_mulai_menetap' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'status_aktif' => ['nullable', 'string', 'in:Aktif,Pindah Keluar,Meninggal Dunia,Menunggu Validasi,Ditolak'],
            'tanggal_pindah' => ['nullable', 'date'],
            'alamat_pindah' => ['nullable', 'string', 'max:255'],
            'tanggal_kematian' => ['nullable', 'date'],
            'catatan_mutasi' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.digits' => 'Nomor Induk Kependudukan (NIK) harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada warga lain.',
            'no_kk.digits' => 'Nomor Kartu Keluarga (KK) harus tepat 16 digit angka.',
            'nama_lengkap.required' => 'Nama lengkap warga wajib diisi.',
            'status_warga.required' => 'Status warga wajib dipilih.',
            'alamat_domisili.required' => 'Alamat domisili warga wajib diisi.',
            'foto_ktp.image' => 'File foto KTP harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'foto_ktp.max' => 'Ukuran foto KTP maksimal 3 MB.',
            'foto_kk.image' => 'File foto Kartu Keluarga (KK) harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'foto_kk.max' => 'Ukuran foto KK maksimal 3 MB.',
        ];
    }
}
