<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class RtScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        // 1. If not authenticated, do not apply user-based filter
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        // 2. Super Admin can see records across all RTs
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return;
        }

        // 3. Admin & Staf RT only see records belonging to their RT
        if (! empty($user->rt_id)) {
            $builder->where($model->getTable() . '.rt_id', $user->rt_id);
        }
    }
}
