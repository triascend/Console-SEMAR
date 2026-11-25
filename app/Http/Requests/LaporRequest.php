<?php

namespace App\Http\Requests;

use App\Models\Rt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaporRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rtParam = $this->route('rt');
        $rtId = null;

        if ($rtParam instanceof Rt) {
            $rtId = $rtParam->id;
        } elseif (is_string($rtParam)) {
            $rtId = Rt::where('slug', $rtParam)->value('id');
        }

        $rules = [
            'judul_laporan' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'foto_bukti' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ];

        // Validasi NIK Pelapor (Anti-Spam & Status Aktif Warga)
        $activeCheck = function ($query) {
            $query->where(function ($q) {
                $q->whereNull('status_aktif')
                    ->orWhereNotIn('status_aktif', ['Menunggu Validasi', 'Menunggu Verifikasi', 'Ditolak', 'Pindah Keluar', 'Meninggal Dunia']);
            });
        };

        if ($this->filled('nik') || ! $this->filled('penduduk_id')) {
            $nikRule = ['required', 'string', 'digits:16'];
            if ($rtId) {
                $nikRule[] = Rule::exists('penduduk', 'nik')->where('rt_id', $rtId)->where($activeCheck);
            } else {
                $nikRule[] = Rule::exists('penduduk', 'nik')->where($activeCheck);
            }
            $rules['nik'] = $nikRule;
            $rules['penduduk_id'] = ['nullable', 'integer', 'exists:penduduk,id'];
        } else {
            $pendudukRule = ['required', 'integer'];
            if ($rtId) {
                $pendudukRule[] = Rule::exists('penduduk', 'id')->where('rt_id', $rtId)->where($activeCheck);
            } else {
                $pendudukRule[] = Rule::exists('penduduk', 'id')->where($activeCheck);
            }
            $rules['penduduk_id'] = $pendudukRule;
            $rules['nik'] = ['nullable', 'string', 'digits:16'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi untuk verifikasi identitas warga.',
            'nik.digits' => 'NIK harus berjumlah 16 digit angka sesuai KTP.',
            'nik.exists' => 'NIK tidak terdaftar sebagai warga di unit RT ini. Pengaduan hanya dapat dikirim oleh warga resmi terdaftar.',
            'penduduk_id.required' => 'Identitas warga wajib dipilih.',
            'penduduk_id.exists' => 'Data warga tidak ditemukan dalam database RT.',
            'judul_laporan.required' => 'Judul laporan tidak boleh kosong.',
            'judul_laporan.max' => 'Judul laporan maksimal 150 karakter.',
            'deskripsi.required' => 'Deskripsi aduan wajib diisi.',
            'foto_bukti.required' => 'Foto bukti kondisi lapangan wajib dilampirkan.',
            'foto_bukti.image' => 'File bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto_bukti.max' => 'Ukuran file foto maksimal adalah 3MB.',
        ];
    }
}
