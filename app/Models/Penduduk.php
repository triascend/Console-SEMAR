<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Penduduk extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'penduduk';

    protected $fillable = [
        'rt_id',
        'nik',
        'no_kk',
        'nama_lengkap',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama',
        'status_perkawinan',
        'pekerjaan',
        'hubungan_keluarga',
        'status_warga',
        'alamat_ktp',
        'alamat_domisili',
        'alamat_rumah',
        'blok_rumah',
        'no_hp',
        'foto_ktp',
    ];

    protected $appends = [
        'foto_ktp_url',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
        ];
    }

    public function pengaduans(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'penduduk_id');
    }

    public function iurans(): HasMany
    {
        return $this->hasMany(IuranWarga::class, 'penduduk_id');
    }

    public function getFotoKtpUrlAttribute(): ?string
    {
        if (! $this->foto_ktp) {
            return null;
        }

        return Storage::disk('public')->url($this->foto_ktp);
    }

    public function getAlamatDomisiliAttribute(): ?string
    {
        return $this->attributes['alamat_domisili'] ?? $this->attributes['alamat_rumah'] ?? null;
    }

    public function setAlamatDomisiliAttribute(?string $value): void
    {
        $this->attributes['alamat_domisili'] = $value;
        $this->attributes['alamat_rumah'] = $value;
    }

    public function getBlokRumahAttribute(): ?string
    {
        return $this->attributes['alamat_domisili'] ?? $this->attributes['alamat_rumah'] ?? null;
    }

    public function setBlokRumahAttribute(?string $value): void
    {
        $this->attributes['alamat_domisili'] = $value;
        $this->attributes['alamat_rumah'] = $value;
    }
}
