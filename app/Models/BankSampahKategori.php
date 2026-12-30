<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankSampahKategori extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_kategori';

    protected $fillable = [
        'rt_id',
        'nama_jenis',
        'satuan',
        'harga_per_satuan',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'harga_per_satuan' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function setoranItems(): HasMany
    {
        return $this->hasMany(BankSampahSetoranItem::class, 'kategori_id');
    }
}
