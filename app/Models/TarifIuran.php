<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TarifIuran extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'tarif_iuran';

    protected $fillable = [
        'rt_id',
        'nama_tarif',
        'jenis_periode',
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

    public function iuranHarians(): HasMany
    {
        return $this->hasMany(IuranHarian::class, 'tarif_iuran_id');
    }
}
