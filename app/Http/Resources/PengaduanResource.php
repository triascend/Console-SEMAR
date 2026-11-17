<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PengaduanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fotoPath = $this->foto_bukti_path ?? $this->foto_bukti ?? $this->lampiran;
        $fotoUrl = null;
        if ($fotoPath) {
            if (str_starts_with($fotoPath, 'http') || str_starts_with($fotoPath, 'data:')) {
                $fotoUrl = $fotoPath;
            } elseif (str_starts_with($fotoPath, '/storage/')) {
                $fotoUrl = $fotoPath;
            } else {
                $fotoUrl = Storage::url($fotoPath);
            }
        }

        return [
            'id' => $this->id,
            'tracking_id' => $this->tracking_id,
            'judul_laporan' => $this->judul_laporan,
            'deskripsi' => $this->deskripsi,
            'foto_bukti_path' => $fotoPath,
            'foto_bukti_url' => $fotoUrl,
            'status' => $this->status,
            'tanggapan_admin' => $this->tanggapan_admin,
            'created_at' => $this->created_at?->format('d M Y H:i'),
            'created_at_human' => $this->created_at?->diffForHumans(),
            'penduduk' => [
                'id' => $this->penduduk?->id,
                'nama_lengkap' => $this->penduduk?->nama_lengkap ?? $this->nama_pelapor,
                'alamat_rumah' => $this->penduduk?->alamat_rumah ?? $this->penduduk?->blok_rumah ?? $this->lokasi,
                'blok_rumah' => $this->penduduk?->alamat_rumah ?? $this->penduduk?->blok_rumah ?? $this->lokasi,
                'status_warga' => $this->penduduk?->status_warga,
            ],
        ];
    }
}
