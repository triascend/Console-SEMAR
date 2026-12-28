<?php

namespace App\Models;

use App\Casts\SemarDecryptOnlyCast;
use App\Casts\SemarEncryptedCast;
use App\Models\Traits\BelongsToRt;
use App\Support\SemarCrypto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Penduduk extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'penduduk';

    protected $fillable = [
        'rt_id',
        'nik',
        'nik_hash',
        'no_kk',
        'no_kk_hash',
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
        'tarif_harian_id',
        'nominal_harian_custom',
        'catatan_harian_custom',
        'catatan',
        'foto_ktp',
        'foto_kk',
    ];

    protected $hidden = [
        'nik_hash',
        'no_kk_hash',
    ];

    protected $appends = [
        'foto_ktp_url',
        'foto_kk_url',
    ];

    protected static function booted(): void
    {
        static::saving(function (Penduduk $model) {
            static $hasHashCols = [];
            $conn = $model->getConnectionName() ?: config('database.default');
            if (! array_key_exists($conn, $hasHashCols)) {
                $hasHashCols[$conn] = Schema::connection($conn)->hasColumn('penduduk', 'nik_hash');
            }

            if ($hasHashCols[$conn]) {
                $model->attributes['nik_hash'] = SemarCrypto::hashIndex($model->attributes['nik'] ?? null);
                $model->attributes['no_kk_hash'] = SemarCrypto::hashIndex($model->attributes['no_kk'] ?? null);
            }
        });
    }

    /**
     * Sinkronisasi otomatis nik_hash & no_kk_hash untuk baris baru yang diinsert langsung oleh Mobile App ke Supabase.
     */
    public static function syncMissingHashes(): void
    {
        static $syncedInRequest = false;
        if ($syncedInRequest && ! app()->runningUnitTests()) {
            return;
        }
        $syncedInRequest = true;

        if (! Schema::hasColumn('penduduk', 'nik_hash')) {
            return;
        }

        $rows = DB::table('penduduk')
            ->select(['id', 'nik', 'no_kk', 'nik_hash', 'no_kk_hash'])
            ->where(function ($q) {
                $q->where(function ($s) {
                    $s->whereNotNull('nik')->where('nik', '!=', '')->whereNull('nik_hash');
                })->orWhere(function ($s) {
                    $s->whereNotNull('no_kk')->where('no_kk', '!=', '')->whereNull('no_kk_hash');
                });
            })
            ->get();

        foreach ($rows as $row) {
            $updates = [];
            if ($row->nik !== null && trim((string) $row->nik) !== '') {
                $plainNik = SemarCrypto::decrypt((string) $row->nik);
                $updates['nik_hash'] = SemarCrypto::hashIndex($plainNik);
                if (! SemarCrypto::isEncrypted((string) $row->nik)) {
                    $updates['nik'] = SemarCrypto::encrypt($plainNik);
                }
            }
            if ($row->no_kk !== null && trim((string) $row->no_kk) !== '') {
                $plainKk = SemarCrypto::decrypt((string) $row->no_kk);
                $updates['no_kk_hash'] = SemarCrypto::hashIndex($plainKk);
                if (! SemarCrypto::isEncrypted((string) $row->no_kk)) {
                    $updates['no_kk'] = SemarCrypto::encrypt($plainKk);
                }
            }
            if (! empty($updates)) {
                DB::table('penduduk')->where('id', $row->id)->update($updates);
            }
        }
    }

    /**
     * Scope pencarian NIK secara akurat baik untuk data terenkripsi (ENC:...) maupun plaintext.
     */
    public function scopeWhereNik(Builder $query, string $nik): Builder
    {
        self::syncMissingHashes();

        $clean = trim($nik);
        $hash = SemarCrypto::hashIndex($clean);

        return $query->where(function ($q) use ($hash, $clean) {
            if ($hash && Schema::hasColumn('penduduk', 'nik_hash')) {
                $q->where('nik_hash', $hash)->orWhere('nik', $clean);
            } else {
                $q->where('nik', $clean);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'nik' => SemarEncryptedCast::class,
            'no_kk' => SemarEncryptedCast::class,
            'no_hp' => SemarDecryptOnlyCast::class,
            'no_hp_pemilik' => SemarDecryptOnlyCast::class,
            'alamat_ktp' => SemarDecryptOnlyCast::class,
            'kontak_darurat_hp' => SemarDecryptOnlyCast::class,
            'foto_ktp' => SemarDecryptOnlyCast::class,
            'foto_kk' => SemarDecryptOnlyCast::class,
            'tanggal_lahir' => 'date:Y-m-d',
            'tanggal_mulai_menetap' => 'date:Y-m-d',
            'tanggal_pindah' => 'date:Y-m-d',
            'tanggal_kematian' => 'date:Y-m-d',
            'nominal_iuran_custom' => 'decimal:2',
            'nominal_harian_custom' => 'decimal:2',
        ];
    }

    public function tarifIuran(): BelongsTo
    {
        return $this->belongsTo(TarifIuran::class, 'tarif_iuran_id');
    }

    public function tarifHarian(): BelongsTo
    {
        return $this->belongsTo(TarifIuran::class, 'tarif_harian_id');
    }

    public function pengaduans(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'penduduk_id');
    }

    public function iurans(): HasMany
    {
        return $this->hasMany(IuranWarga::class, 'penduduk_id');
    }

    public function iuranHarians(): HasMany
    {
        return $this->hasMany(IuranHarian::class, 'penduduk_id');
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
