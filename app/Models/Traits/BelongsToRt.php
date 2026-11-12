<?php

namespace App\Models\Traits;

use App\Models\Rt;
use App\Models\Scopes\RtScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToRt
{
    /**
     * Boot the BelongsToRt trait for a model.
     */
    public static function bootBelongsToRt(): void
    {
        static::addGlobalScope(new RtScope());

        static::creating(function ($model) {
            if (empty($model->rt_id) && Auth::check() && ! empty(Auth::user()?->rt_id)) {
                $model->rt_id = Auth::user()->rt_id;
            }
        });
    }

    /**
     * Relasi ke entitas RT pemilik data.
     */
    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class, 'rt_id');
    }
}
