<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankSampahJadwal extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_jadwal';

    protected $fillable = [
        'rt_id',
        'judul_kegiatan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'koordinator',
        'no_hp_koordinator',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }
}

