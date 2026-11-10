<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemModule extends Model
{
    use HasFactory;

    protected $table = 'system_modules';

    protected $fillable = [
        'key',
        'name',
        'description',
        'is_active',
        'is_core',
        'icon',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_core' => 'boolean',
        'order' => 'integer',
    ];
}
