<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TarifIuran extends Model
{
    use HasFactory;

    protected $table = 'tarif_iuran';

    protected $fillable = [
        'nama_tarif',
        'nominal',
        'target_warga',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function iurans(): HasMany
    {
        return $this->hasMany(IuranWarga::class, 'tarif_iuran_id');
    }
}
