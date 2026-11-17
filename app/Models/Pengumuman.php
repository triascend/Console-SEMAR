<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'pengumuman';

    protected $fillable = [
        'rt_id',
        'judul',
        'kategori',
        'isi',
        'lampiran_gambar',
        'tanggal_kegiatan',
        'lokasi_kegiatan',
        'kontak_pic',
        'is_pinned',
        'is_aktif',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_aktif' => 'boolean',
            'tanggal_kegiatan' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

