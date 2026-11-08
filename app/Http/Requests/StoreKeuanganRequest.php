<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKeuanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis_transaksi' => ['required', 'string', 'in:Masuk,Keluar'],
            'kategori' => ['required', 'string', 'max:50'],
            'nominal' => ['required', 'numeric', 'min:100', 'max:9999999999.99'],
            'tanggal_transaksi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_transaksi.required' => 'Jenis transaksi wajib dipilih (Masuk/Keluar).',
            'kategori.required' => 'Kategori transaksi wajib diisi.',
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'nominal.min' => 'Nominal minimal adalah Rp 100.',
            'tanggal_transaksi.required' => 'Tanggal transaksi wajib diisi.',
        ];
    }
}
