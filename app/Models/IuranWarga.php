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
        'bulan',
        'tahun',
        'nominal',
        'status',
        'metode_pembayaran',
        'tanggal_bayar',
        'nomor_kwitansi',
        'catatan',
        'user_id',
        'keuangan_id',
    ];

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
