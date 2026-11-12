<?php

namespace App\Models;

use Database\Factories\RtFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rt extends Model
{
    /** @use HasFactory<RtFactory> */
    use HasFactory;

    protected $table = 'rts';

    protected $fillable = [
        'nama_rt',
        'nomor_rt',
        'nomor_rw',
        'nama_lingkungan',
        'kelurahan',
        'kecamatan',
        'kabupaten_kota',
        'provinsi',
        'slug',
        'logo',
        'status_aktif',
        'keterangan',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'rt_id');
    }

    public function penduduk(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'rt_id');
    }

    public function keuangan(): HasMany
    {
        return $this->hasMany(Keuangan::class, 'rt_id');
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'rt_id');
    }

    public function tarifIuran(): HasMany
    {
        return $this->hasMany(TarifIuran::class, 'rt_id');
    }

    public function iuranWarga(): HasMany
    {
        return $this->hasMany(IuranWarga::class, 'rt_id');
    }
}
