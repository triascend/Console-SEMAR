<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankSampahPenarikan extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_penarikan';

    protected $fillable = [
        'rt_id',
        'penduduk_id',
        'kode_penarikan',
        'tanggal_tarik',
        'nominal',
        'metode',
        'catatan',
        'user_id',
    ];

    protected $casts = [
        'tanggal_tarik' => 'date:Y-m-d',
        'nominal' => 'decimal:2',
    ];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
