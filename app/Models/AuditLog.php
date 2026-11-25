<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'rt_id',
        'action',
        'target_type',
        'target_id',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class);
    }

    /**
     * Helper cepat & aman untuk merekam jejak aktivitas kependudukan.
     */
    public static function record(string $action, ?Model $target = null, ?string $description = null, ?Request $request = null): ?self
    {
        try {
            $req = $request ?? request();
            $user = $req?->user();

            $rtId = $user?->rt_id;
            if (! $rtId && $target && isset($target->rt_id)) {
                $rtId = $target->rt_id;
            }

            return static::create([
                'user_id' => $user?->id,
                'rt_id' => $rtId,
                'action' => $action,
                'target_type' => $target ? get_class($target) : null,
                'target_id' => $target?->getKey(),
                'description' => $description,
                'ip_address' => $req?->ip(),
                'user_agent' => $req ? substr((string) $req->userAgent(), 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Log audit tidak boleh menghambat / melempar exception fatal jika terjadi gangguan minor
            report($e);
            return null;
        }
    }
}
