<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankSampahKatalog extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_katalog';

    protected $fillable = [
        'rt_id',
        'kategori',
        'nama_item',
        'satuan',
        'harga_per_satuan',
        'deskripsi_syarat',
        'icon',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_satuan' => 'float',
            'is_aktif' => 'boolean',
        ];
    }
}

