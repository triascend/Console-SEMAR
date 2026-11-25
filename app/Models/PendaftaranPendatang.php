<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PendaftaranPendatang extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'pendaftaran_pendatang';

    protected $fillable = [
        'rt_id',
        'kode_registrasi',
        'nama_lengkap',
        'nik',
        'no_hp',
        'jenis_kelamin',
        'agama',
        'pekerjaan',
        'tipe_hunian',
        'nama_pemilik_hunian',
        'no_hp_pemilik',
        'alamat_asal',
        'alamat_domisili_rt14',
        'blok_rumah',
        'tanggal_mulai_tinggal',
        'alasan_tinggal',
        'kontak_darurat_nama',
        'kontak_darurat_hp',
        'kontak_darurat_hubungan',
        'foto_identitas_path',
        'status',
        'catatan_admin',
        'verified_by',
        'verified_at',
    ];

    protected $appends = [
        'foto_identitas_url',
        'nik_masked',
        'no_hp_masked',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai_tinggal' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getFotoIdentitasUrlAttribute(): ?string
    {
        if (! $this->foto_identitas_path) {
            return null;
        }

        if (Storage::disk('local')->exists($this->foto_identitas_path) || str_starts_with($this->foto_identitas_path, 'documents/')) {
            return route('admin.pendatang.dokumen', $this->id);
        }

        return Storage::disk('public')->url($this->foto_identitas_path);
    }

    /**
     * Sensor NIK untuk menjaga kerahasiaan data pribadi (contoh: 320108********0001)
     */
    public function getNikMaskedAttribute(): ?string
    {
        if (! $this->nik) {
            return null;
        }

        $length = strlen($this->nik);
        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($this->nik, 0, 6) . str_repeat('*', max(4, $length - 10)) . substr($this->nik, -4);
    }

    /**
     * Sensor Nomor HP untuk privasi publik (contoh: 0812****8901)
     */
    public function getNoHpMaskedAttribute(): ?string
    {
        if (! $this->no_hp) {
            return null;
        }

        $length = strlen($this->no_hp);
        if ($length <= 6) {
            return substr($this->no_hp, 0, 3) . '***';
        }

        return substr($this->no_hp, 0, 4) . '****' . substr($this->no_hp, -4);
    }
}

