<?php

namespace App\Models;

use App\Models\Traits\BelongsToRt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankSampahSetting extends Model
{
    use HasFactory, BelongsToRt;

    protected $table = 'bank_sampah_settings';

    protected $fillable = [
        'rt_id',
        'persen_warga',
        'persen_pengurus',
    ];

    protected $casts = [
        'persen_warga' => 'decimal:2',
        'persen_pengurus' => 'decimal:2',
    ];
}
