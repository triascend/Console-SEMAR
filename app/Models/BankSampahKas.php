<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankSampahKas extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_kas';

    protected $fillable = [
        'rt_id',
        'jenis_transaksi',
        'kategori',
        'nominal',
        'keterangan',
        'tanggal_transaksi',
        'is_auto_split',
        'user_id',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_transaksi' => 'date:Y-m-d',
        'is_auto_split' => 'boolean',
    ];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
