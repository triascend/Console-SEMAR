<?php

namespace App\Models;

use Database\Factories\RtFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rt extends Model
{
    /** @use HasFactory<RtFactory> */
    use HasFactory;

    protected $table = 'rts';

    protected $fillable = [
        'nama_rt',
        'nama_rw',
        'nomor_rt',
        'nomor_rw',
        'nama_lingkungan',
        'kelurahan',
        'kecamatan',
        'kota',
        'kabupaten_kota',
        'provinsi',
        'kode_pos',
        'nama_ketua_rt',
        'no_hp_ketua_rt',
        'slug',
        'logo',
        'modules',
        'status_aktif',
        'keterangan',
    ];

    public function getKabupatenKotaAttribute($value): ?string
    {
        return $value ?: $this->kota;
    }

    public function getKotaAttribute($value): ?string
    {
        return $value ?: $this->attributes['kabupaten_kota'] ?? null;
    }

    public function getNomorRtAttribute($value): string
    {
        if (! empty($value)) {
            return (string) $value;
        }
        $digits = preg_replace('/\D/', '', $this->nama_rt ?? '');
        return ! empty($digits) ? $digits : '14';
    }

    public function getNomorRwAttribute($value): string
    {
        if (! empty($value)) {
            return (string) $value;
        }
        $digits = preg_replace('/\D/', '', $this->nama_rw ?? '');
        return ! empty($digits) ? $digits : '03';
    }

    protected $casts = [
        'status_aktif' => 'boolean',
        'modules' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'rt_id');
    }

    public function ketuaRt(): HasOne
    {
        return $this->hasOne(User::class, 'rt_id')
            ->where(function ($q) {
                $q->where('jabatan', 'like', '%Ketua%')
                    ->orWhere('role', 'admin');
            })
            ->oldest();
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

    /**
     * Cek apakah modul tertentu diizinkan/aktif untuk RT ini.
     */
    public function isModuleEnabled(string $key): bool
    {
        if (empty($this->modules) || ! is_array($this->modules)) {
            return true;
        }

        if (array_key_exists($key, $this->modules)) {
            return (bool) $this->modules[$key];
        }

        return true;
    }
}
