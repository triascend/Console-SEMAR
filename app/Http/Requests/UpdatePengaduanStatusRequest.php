<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengaduanStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:Menunggu,Diproses,Selesai,Ditolak'],
            'tanggapan_admin' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pengaduan wajib dipilih.',
            'status.in' => 'Status tidak valid.',
        ];
    }
}
