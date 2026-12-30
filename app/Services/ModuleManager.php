<?php

namespace App\Services;

use App\Models\SystemModule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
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
        [
            'key' => 'bank_sampah',
            'name' => 'Bank Sampah',
            'description' => 'Penimbangan setoran sampah warga, custom bagi hasil warga & pengurus, tabungan warga, dan kas bank sampah.',
            'is_active' => true,
            'is_core' => false,
            'icon' => 'recycle',
            'order' => 7,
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

        $activeKeys = $this->getActiveKeys($rt);

        return ! empty($activeKeys[$key]);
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

        $keys = Cache::remember('system_modules_global_keys', 3600, function () {
            if (! Schema::hasTable('system_modules')) {
                return collect(self::DEFAULT_MODULES)->pluck('is_active', 'key')->toArray();
            }

            $this->ensureDefaultsSeeded();
            return SystemModule::all()->pluck('is_active', 'key')->toArray();
        });

        // Saring berdasarkan RT jika bukan Super Admin
        $rtModules = null;
        if (! $rt && auth()->check()) {
            $user = auth()->user();
            if (! (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) && ! empty($user->rt_id)) {
                $rtModules = Cache::remember("rt_modules_config_{$user->rt_id}", 3600, function () use ($user) {
                    $record = \App\Models\Rt::find($user->rt_id);
                    return $record ? (array) $record->modules : [];
                });
            }
        } elseif ($rt) {
            $rtModules = is_array($rt->modules) ? $rt->modules : [];
        }

        if (! empty($rtModules) && is_array($rtModules)) {
            foreach ($keys as $k => $val) {
                if (isset($rtModules[$k])) {
                    $keys[$k] = $val && (bool) $rtModules[$k];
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
        $this->clearCache();

        return true;
    }

    /**
     * Bersihkan cache modul agar perubahan langsung terlihat.
     */
    public function clearCache(?int $rtId = null): void
    {
        Cache::forget('system_modules_global_keys');
        if ($rtId) {
            Cache::forget("rt_modules_config_{$rtId}");
        }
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
