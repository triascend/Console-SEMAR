<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
            if ($model->bulan !== null && $model->periode_bulan === null) {
                $model->periode_bulan = $model->bulan;
            } elseif ($model->periode_bulan !== null && $model->bulan === null) {
                $model->bulan = $model->periode_bulan;
            }

            if ($model->tahun !== null && $model->periode_tahun === null) {
                $model->periode_tahun = $model->tahun;
            } elseif ($model->periode_tahun !== null && $model->tahun === null) {
                $model->tahun = $model->periode_tahun;
            }

            if ($model->tarif_iuran_id !== null && $model->tarif_id === null) {
                $model->tarif_id = $model->tarif_iuran_id;
            } elseif ($model->tarif_id !== null && $model->tarif_iuran_id === null) {
                $model->tarif_iuran_id = $model->tarif_id;
            }
        });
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
