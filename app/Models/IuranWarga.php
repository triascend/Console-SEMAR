<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class IuranWarga extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'iuran_warga';

    protected $fillable = [
        'rt_id',
        'penduduk_id',
        'tarif_iuran_id',
        'tarif_id',
        'nomor_kk',
        'blok_rumah',
        'nama_warga',
        'bulan',
        'tahun',
        'periode_bulan',
        'periode_tahun',
        'nominal',
        'status',
        'metode_pembayaran',
        'tanggal_bayar',
        'nomor_kwitansi',
        'catatan',
        'user_id',
        'keuangan_id',
    ];

    protected static function booted(): void
    {
        static::saving(function (IuranWarga $model) {
            if ($model->bulan === null && isset($model->attributes['periode_bulan'])) {
                $model->bulan = $model->attributes['periode_bulan'];
            }
            if ($model->tahun === null && isset($model->attributes['periode_tahun'])) {
                $model->tahun = $model->attributes['periode_tahun'];
            }
            if ($model->tarif_iuran_id === null && isset($model->attributes['tarif_id'])) {
                $model->tarif_iuran_id = $model->attributes['tarif_id'];
            }

            static $schemaColumns = null;
            if ($schemaColumns === null) {
                $schemaColumns = array_flip(Schema::getColumnListing('iuran_warga'));
            }

            if (isset($schemaColumns['periode_bulan'])) {
                $model->attributes['periode_bulan'] = $model->bulan;
            } else {
                unset($model->attributes['periode_bulan']);
            }

            if (isset($schemaColumns['periode_tahun'])) {
                $model->attributes['periode_tahun'] = $model->tahun;
            } else {
                unset($model->attributes['periode_tahun']);
            }

            if (isset($schemaColumns['tarif_id'])) {
                $model->attributes['tarif_id'] = $model->tarif_iuran_id;
            } else {
                unset($model->attributes['tarif_id']);
            }

            // Hapus alias virtual non-kolom agar tidak memicu error column not found pada database
            foreach (['nomor_kk', 'blok_rumah', 'nama_warga'] as $virtualCol) {
                if (! isset($schemaColumns[$virtualCol])) {
                    unset($model->attributes[$virtualCol]);
                }
            }
        });
    }

    public function getPeriodeBulanAttribute()
    {
        return $this->attributes['bulan'] ?? null;
    }

    public function getPeriodeTahunAttribute()
    {
        return $this->attributes['tahun'] ?? null;
    }

    public function getTarifIdAttribute()
    {
        return $this->attributes['tarif_iuran_id'] ?? null;
    }

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'nominal' => 'decimal:2',
        'tanggal_bayar' => 'date',
    ];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    public function tarifIuran(): BelongsTo
    {
        return $this->belongsTo(TarifIuran::class, 'tarif_iuran_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function keuangan(): BelongsTo
    {
        return $this->belongsTo(Keuangan::class, 'keuangan_id');
    }
}
