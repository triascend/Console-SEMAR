<?php

namespace App\Services;

use App\Models\Penduduk;
use App\Models\Pengaduan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PengaduanService
{
    /**
     * Generate a unique tracking ID in format RT-YYMM-XXXX
     */
    public function generateTrackingId(): string
    {
        $prefix = 'RT-' . date('ym') . '-';

        do {
            $random = strtoupper(Str::random(4));
            $trackingId = $prefix . $random;
        } while (Pengaduan::where('tracking_id', $trackingId)->exists());

        return $trackingId;
    }

    /**
     * Create a new complaint record with uploaded evidence photo.
     */
    public function createComplaint(array $data, ?UploadedFile $photo): Pengaduan
    {
        $trackingId = $this->generateTrackingId();

        $photoPath = '';
        if ($photo) {
            $photoPath = $photo->store('complaints', 'public');
        }

        $rtId = $data['rt_id'] ?? null;
        if (! $rtId && ! empty($data['penduduk_id'])) {
            $rtId = Penduduk::withoutGlobalScopes()->where('id', $data['penduduk_id'])->value('rt_id');
        }

        $nikPelapor = $data['nik'] ?? $data['nik_pelapor'] ?? null;
        if (! $nikPelapor && ! empty($data['penduduk_id'])) {
            $nikPelapor = Penduduk::withoutGlobalScopes()->where('id', $data['penduduk_id'])->value('nik');
        }

        return Pengaduan::create([
            'rt_id' => $rtId,
            'tracking_id' => $trackingId,
            'penduduk_id' => $data['penduduk_id'] ?? null,
            'nik_pelapor' => $nikPelapor,
            'judul_laporan' => $data['judul_laporan'],
            'judul' => $data['judul_laporan'],
            'deskripsi' => $data['deskripsi'],
            'isi_pengaduan' => $data['deskripsi'],
            'foto_bukti_path' => $photoPath,
            'foto_bukti' => $photoPath,
            'lampiran' => $photoPath ? '/storage/' . $photoPath : null,
            'kategori' => $data['kategori'] ?? 'Lainnya',
            'status' => 'Menunggu',
            'tanggapan_admin' => null,
            'tanggapan' => null,
        ]);
    }
}
