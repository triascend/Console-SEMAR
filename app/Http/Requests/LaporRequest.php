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

        $pendudukRule = ['required', 'integer'];
        if ($rtId) {
            $pendudukRule[] = Rule::exists('penduduk', 'id')->where('rt_id', $rtId);
        } else {
            $pendudukRule[] = 'exists:penduduk,id';
        }

        return [
            'penduduk_id' => $pendudukRule,
            'judul_laporan' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'foto_bukti' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ];
    }

    public function messages(): array
    {
        return [
            'penduduk_id.required' => 'Nama warga wajib dipilih dari daftar pencarian.',
            'penduduk_id.exists' => 'Data warga tidak ditemukan dalam database RT.',
            'judul_laporan.required' => 'Judul laporan tidak boleh kosong.',
            'deskripsi.required' => 'Deskripsi aduan wajib diisi.',
            'foto_bukti.required' => 'Foto bukti kondisi lapangan wajib dilampirkan.',
            'foto_bukti.image' => 'File bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto_bukti.max' => 'Ukuran file foto maksimal adalah 3MB.',
        ];
    }
}
