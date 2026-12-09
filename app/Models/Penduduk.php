<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'pendidikan_terakhir',
        'golongan_darah',
        'hubungan_keluarga',
        'status_warga',
        'alamat_ktp',
        'alamat_domisili',
        'alamat_rumah',
        'blok_rumah',
        'no_hp',
        'nama_pemilik_hunian',
        'no_hp_pemilik',
        'kontak_darurat_nama',
        'kontak_darurat_hubungan',
        'kontak_darurat_hp',
        'tanggal_mulai_menetap',
        'alasan_menetap',
        'status_aktif',
        'tanggal_pindah',
        'alamat_pindah',
        'tanggal_kematian',
        'catatan_mutasi',
        'tarif_iuran_id',
        'nominal_iuran_custom',
        'catatan_iuran_custom',
        'catatan',
        'foto_ktp',
        'foto_kk',
    ];

    protected $appends = [
        'foto_ktp_url',
        'foto_kk_url',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
            'tanggal_mulai_menetap' => 'date:Y-m-d',
            'tanggal_pindah' => 'date:Y-m-d',
            'tanggal_kematian' => 'date:Y-m-d',
            'nominal_iuran_custom' => 'decimal:2',
        ];
    }

    public function tarifIuran(): BelongsTo
    {
        return $this->belongsTo(TarifIuran::class, 'tarif_iuran_id');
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

        if (str_starts_with($this->foto_ktp, 'data:image') || str_starts_with($this->foto_ktp, 'http')) {
            return $this->foto_ktp;
        }

        return route('admin.penduduk.dokumen', ['penduduk' => $this->id, 'type' => 'ktp']);
    }

    public function getFotoKkUrlAttribute(): ?string
    {
        if (! $this->foto_kk) {
            return null;
        }

        if (str_starts_with($this->foto_kk, 'data:image') || str_starts_with($this->foto_kk, 'http')) {
            return $this->foto_kk;
        }

        return route('admin.penduduk.dokumen', ['penduduk' => $this->id, 'type' => 'kk']);
    }

    public function getAlamatRumahAttribute(): ?string
    {
        return $this->attributes['alamat_rumah'] ?? $this->attributes['alamat_domisili'] ?? null;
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
