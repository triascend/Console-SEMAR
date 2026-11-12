<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keuangan extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'keuangan';

    protected $fillable = [
        'rt_id',
        'jenis_transaksi',
        'kategori',
        'nominal',
        'keterangan',
        'tanggal_transaksi',
        'user_id',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_transaksi' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
