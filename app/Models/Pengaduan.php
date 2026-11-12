<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'pengaduan';

    protected $fillable = [
        'rt_id',
        'tracking_id',
        'penduduk_id',
        'judul_laporan',
        'deskripsi',
        'foto_bukti_path',
        'status',
        'tanggapan_admin',
    ];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }
}
