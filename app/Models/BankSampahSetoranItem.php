<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankSampahSetoranItem extends Model
{
    use HasFactory;

    protected $table = 'bank_sampah_setoran_items';

    protected $fillable = [
        'setoran_id',
        'kategori_id',
        'nama_jenis',
        'satuan',
        'berat',
        'harga_per_satuan',
        'subtotal',
    ];

    protected $casts = [
        'berat' => 'decimal:2',
        'harga_per_satuan' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function setoran(): BelongsTo
    {
        return $this->belongsTo(BankSampahSetoran::class, 'setoran_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(BankSampahKategori::class, 'kategori_id');
    }
}
