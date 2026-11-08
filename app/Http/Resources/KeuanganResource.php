<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KeuanganResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'jenis_transaksi' => $this->jenis_transaksi,
            'kategori' => $this->kategori,
            'nominal' => (float) $this->nominal,
            'nominal_formatted' => 'Rp ' . number_format((float) $this->nominal, 0, ',', '.'),
            'keterangan' => $this->keterangan,
            'tanggal_transaksi' => $this->tanggal_transaksi?->format('Y-m-d'),
            'tanggal_transaksi_formatted' => $this->tanggal_transaksi?->format('d M Y'),
            'pencatat' => $this->user?->name,
            'created_at' => $this->created_at?->format('d M Y H:i'),
        ];
    }
}
