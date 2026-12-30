<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'jabatan', 'role', 'permissions', 'email', 'no_hp', 'password', 'created_by', 'rt', 'rt_id', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const AVAILABLE_PERMISSIONS = [
        'penduduk',
        'iuran',
        'keuangan',
        'pengaduan',
        'bank_sampah',
        'laporan',
        'pengurus',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isKetuaRT(): bool
    {
        $role = $this->role ?? 'admin';
        $jabatan = strtolower($this->jabatan ?? '');

        return ($role === 'admin' || $role === 'super_admin') && (
            str_contains($jabatan, 'ketua') ||
            $this->jabatan === 'Ketua RT'
        );
    }

    public function hasPermission(string $menu): bool
    {
        // 1. Super Admin has full permission to EVERYTHING, including 'modul'
        if ($this->isSuperAdmin()) {
            return true;
        }

        // 'modul' setting is exclusively reserved for Super Admin
        if ($menu === 'modul') {
            return false;
        }

        // 2. Ketua RT has full access to all operational menus & pengurus
        if ($this->isKetuaRT()) {
            return in_array($menu, self::AVAILABLE_PERMISSIONS);
        }

        // 3. Backward compatibility: if permissions is null, default to standard operational menus
        if ($this->permissions === null) {
            return in_array($menu, ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan']);
        }

        // 4. Staff / Member: checks specific assigned permissions
        return is_array($this->permissions) && in_array($menu, $this->permissions);
    }

    public function getAllowedMenus(): array
    {
        if ($this->isSuperAdmin()) {
            return array_merge(self::AVAILABLE_PERMISSIONS, ['modul']);
        }

        if ($this->isKetuaRT()) {
            return self::AVAILABLE_PERMISSIONS;
        }

        if ($this->permissions === null) {
            return ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan'];
        }

        return (array) $this->permissions;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function createdUsers(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class, 'rt_id');
    }

    public function getRtAdminId(): int
    {
        if ($this->isKetuaRT()) {
            return $this->id;
        }

        return $this->created_by ?? $this->id;
    }
}
