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
        'singkatan',
        'nama_rw',
        'kelurahan',
        'kecamatan',
        'kota',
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

    protected $casts = [
        'status_aktif' => 'boolean',
        'modules' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(function (Rt $rt) {
            \Illuminate\Support\Facades\Cache::forget("rt_profile_{$rt->id}");
            \Illuminate\Support\Facades\Cache::forget("rt_modules_config_{$rt->id}");
            if ($rt->slug) {
                \Illuminate\Support\Facades\Cache::forget("rt_slug_{$rt->slug}");
            }
            app(\App\Services\ModuleManager::class)->clearCache($rt->id);
        });

        static::deleted(function (Rt $rt) {
            \Illuminate\Support\Facades\Cache::forget("rt_profile_{$rt->id}");
            \Illuminate\Support\Facades\Cache::forget("rt_modules_config_{$rt->id}");
            if ($rt->slug) {
                \Illuminate\Support\Facades\Cache::forget("rt_slug_{$rt->slug}");
            }
            app(\App\Services\ModuleManager::class)->clearCache($rt->id);
        });
    }

    /**
     * Accessor nomor_rt (diambil dinamis dari nama_rt untuk backward compatibility)
     */
    public function getNomorRtAttribute(): string
    {
        $digits = preg_replace('/\D/', '', (string) ($this->nama_rt ?? ''));
        return ! empty($digits) ? $digits : (string) ($this->nama_rt ?? '');
    }

    /**
     * Accessor nomor_rw (diambil dinamis dari nama_rw untuk backward compatibility)
     */
    public function getNomorRwAttribute(): string
    {
        $digits = preg_replace('/\D/', '', (string) ($this->nama_rw ?? ''));
        return ! empty($digits) ? $digits : (string) ($this->nama_rw ?? '');
    }

    /**
     * Accessor nama_lingkungan (fallback dinamis dari nama_rt & kelurahan)
     */
    public function getNamaLingkunganAttribute(): string
    {
        $parts = array_filter([$this->nama_rt, $this->nama_rw, $this->kelurahan]);
        return ! empty($parts) ? implode(' ', $parts) : ($this->nama_rt ?? 'Lingkungan RT');
    }

    /**
     * Accessor kabupaten_kota (mengarah langsung ke kota)
     */
    public function getKabupatenKotaAttribute(): ?string
    {
        return $this->kota;
    }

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
