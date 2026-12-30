<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankSampahSetoran extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_setoran';

    protected $fillable = [
        'rt_id',
        'penduduk_id',
        'kode_struk',
        'tanggal_setor',
        'total_berat',
        'total_nilai',
        'persen_warga',
        'persen_pengurus',
        'nominal_warga',
        'nominal_pengurus',
        'catatan',
        'kas_id',
        'user_id',
    ];

    protected $casts = [
        'tanggal_setor' => 'date:Y-m-d',
        'total_berat' => 'decimal:2',
        'total_nilai' => 'decimal:2',
        'persen_warga' => 'decimal:2',
        'persen_pengurus' => 'decimal:2',
        'nominal_warga' => 'decimal:2',
        'nominal_pengurus' => 'decimal:2',
    ];

    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BankSampahSetoranItem::class, 'setoran_id');
    }

    public function kas(): BelongsTo
    {
        return $this->belongsTo(BankSampahKas::class, 'kas_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
