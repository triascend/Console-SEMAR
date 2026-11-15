<?php

namespace App\Services;

use App\Models\SystemModule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ModuleManager
{
    /**
     * Default module definitions for the application.
     */
    public const DEFAULT_MODULES = [
        [
            'key' => 'penduduk',
            'name' => 'Data Penduduk',
            'description' => 'Manajemen data warga, kepala keluarga, dan verifikasi identitas alamat.',
            'is_active' => true,
            'is_core' => true,
            'icon' => 'users',
            'order' => 1,
        ],
        [
            'key' => 'pengurus',
            'name' => 'Pengurus RT',
            'description' => 'Multi-akun pengurus, audit trail, dan otorisasi akses pengurus lingkungan.',
            'is_active' => true,
            'is_core' => true,
            'icon' => 'user-group',
            'order' => 2,
        ],
        [
            'key' => 'keuangan',
            'name' => 'Kas & Keuangan',
            'description' => 'Buku kas RT, pencatatan arus masuk/keluar, dan pelaporan saldo kas.',
            'is_active' => true,
            'is_core' => false,
            'icon' => 'banknotes',
            'order' => 3,
        ],
        [
            'key' => 'pengaduan',
            'name' => 'Pengaduan Warga',
            'description' => 'Portal publik aduan warga bebas login, pelacakan tracking ID, dan tindak lanjut aduan.',
            'is_active' => true,
            'is_core' => false,
            'icon' => 'inbox-stack',
            'order' => 4,
        ],
        [
            'key' => 'iuran',
            'name' => 'Iuran Warga',
            'description' => 'Matriks iuran bulanan per rumah, custom tarif warga/kontrak, auto-sync kas, dan kwitansi WA.',
            'is_active' => true,
            'is_core' => false,
            'icon' => 'receipt',
            'order' => 5,
        ],
        [
            'key' => 'laporan',
            'name' => 'Laporan & Rekap Ekspor',
            'description' => 'Ekspor laporan pertanggungjawaban kas RT, rekap iuran tahunan, dan data warga format PDF & Excel.',
            'is_active' => true,
            'is_core' => false,
            'icon' => 'document-arrow-down',
            'order' => 6,
        ],
    ];

    /**
     * Cek apakah sebuah modul aktif (mendukung pengecekan spesifik per RT).
     * Super Admin selalu memiliki akses ke seluruh modul sistem.
     */
    public function isEnabled(string $key, ?\App\Models\Rt $rt = null): bool
    {
        // Super Admin selalu memiliki semua modul terbuka
        if (auth()->check()) {
            $user = auth()->user();
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return true;
            }
        }

        if (! Schema::hasTable('system_modules')) {
            return true;
        }

        $module = SystemModule::where('key', $key)->first();

        $globallyActive = true;
        if (! $module) {
            // Jika modul belum terdaftar di database tapi ada di default
            $default = collect(self::DEFAULT_MODULES)->firstWhere('key', $key);
            $globallyActive = $default ? (bool) $default['is_active'] : false;
        } else {
            $globallyActive = (bool) $module->is_active;
        }

        if (! $globallyActive) {
            return false;
        }

        // Periksa batasan per RT jika bukan Super Admin
        if (! $rt && auth()->check()) {
            $user = auth()->user();
            if (! (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) && ! empty($user->rt_id)) {
                $rt = $user->relationLoaded('rt') ? $user->rt : \App\Models\Rt::find($user->rt_id);
            }
        }

        if ($rt) {
            return $rt->isModuleEnabled($key);
        }

        return true;
    }

    /**
     * Ambil seluruh modul berurutan.
     */
    public function getAll(): Collection
    {
        if (! Schema::hasTable('system_modules')) {
            return collect(self::DEFAULT_MODULES)->map(fn ($m) => (object) $m);
        }

        $this->ensureDefaultsSeeded();

        return SystemModule::orderBy('order')->get();
    }

    /**
     * Ambil associative array status aktif semua modul (untuk shared Inertia props).
     * Contoh: ['penduduk' => true, 'keuangan' => true, 'iuran' => false]
     * Super Admin selalu mendapatkan status aktif (true) untuk seluruh modul.
     */
    public function getActiveKeys(?\App\Models\Rt $rt = null): array
    {
        // Super Admin selalu memiliki semua modul terbuka
        if (auth()->check()) {
            $user = auth()->user();
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                $allKeys = [];
                foreach (self::DEFAULT_MODULES as $def) {
                    $allKeys[$def['key']] = true;
                }
                return $allKeys;
            }
        }

        if (! Schema::hasTable('system_modules')) {
            $keys = collect(self::DEFAULT_MODULES)->pluck('is_active', 'key')->toArray();
        } else {
            $this->ensureDefaultsSeeded();
            $keys = SystemModule::all()->pluck('is_active', 'key')->toArray();
        }

        // Saring berdasarkan RT jika bukan Super Admin
        if (! $rt && auth()->check()) {
            $user = auth()->user();
            if (! (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) && ! empty($user->rt_id)) {
                $rt = $user->relationLoaded('rt') ? $user->rt : \App\Models\Rt::find($user->rt_id);
            }
        }

        if ($rt && ! empty($rt->modules) && is_array($rt->modules)) {
            foreach ($keys as $k => $val) {
                if (isset($rt->modules[$k])) {
                    $keys[$k] = $val && (bool) $rt->modules[$k];
                }
            }
        }

        return $keys;
    }

    /**
     * Ubah status aktif sebuah modul (modul core tidak bisa dinonaktifkan).
     */
    public function toggle(string $key, bool $status): bool
    {
        $module = SystemModule::where('key', $key)->first();

        if (! $module) {
            return false;
        }

        if ($module->is_core && ! $status) {
            // Core module cannot be disabled
            return false;
        }

        $module->update(['is_active' => $status]);

        return true;
    }

    /**
     * Pastikan seluruh modul default ada di database.
     */
    public function ensureDefaultsSeeded(): void
    {
        if (! Schema::hasTable('system_modules')) {
            return;
        }

        foreach (self::DEFAULT_MODULES as $def) {
            SystemModule::firstOrCreate(
                ['key' => $def['key']],
                $def
            );
        }
    }
}
