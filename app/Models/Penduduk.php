<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penduduk extends Model
{
    use HasFactory;

    protected $table = 'penduduk';

    protected $fillable = [
        'nama_lengkap',
        'status_warga',
        'alamat_rumah',
        'blok_rumah',
        'no_hp',
    ];

    public function pengaduans(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'penduduk_id');
    }

    public function iurans(): HasMany
    {
        return $this->hasMany(IuranWarga::class, 'penduduk_id');
    }

    public function getBlokRumahAttribute(): ?string
    {
        return $this->attributes['alamat_rumah'] ?? null;
    }

    public function setBlokRumahAttribute(?string $value): void
    {
        $this->attributes['alamat_rumah'] = $value;
    }
}
