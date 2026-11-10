<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PengaduanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tracking_id' => $this->tracking_id,
            'judul_laporan' => $this->judul_laporan,
            'deskripsi' => $this->deskripsi,
            'foto_bukti_path' => $this->foto_bukti_path,
            'foto_bukti_url' => $this->foto_bukti_path ? Storage::url($this->foto_bukti_path) : null,
            'status' => $this->status,
            'tanggapan_admin' => $this->tanggapan_admin,
            'created_at' => $this->created_at?->format('d M Y H:i'),
            'created_at_human' => $this->created_at?->diffForHumans(),
            'penduduk' => [
                'id' => $this->penduduk?->id,
                'nama_lengkap' => $this->penduduk?->nama_lengkap,
                'alamat_rumah' => $this->penduduk?->alamat_rumah ?? $this->penduduk?->blok_rumah,
                'blok_rumah' => $this->penduduk?->alamat_rumah ?? $this->penduduk?->blok_rumah,
                'status_warga' => $this->penduduk?->status_warga,
            ],
        ];
    }
}
