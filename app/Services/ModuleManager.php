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
     * Cek apakah sebuah modul aktif.
     */
    public function isEnabled(string $key): bool
    {
        if (! Schema::hasTable('system_modules')) {
            return true;
        }

        $module = SystemModule::where('key', $key)->first();

        if (! $module) {
            // Jika modul belum terdaftar di database tapi ada di default
            $default = collect(self::DEFAULT_MODULES)->firstWhere('key', $key);
            return $default ? $default['is_active'] : false;
        }

        return (bool) $module->is_active;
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
     */
    public function getActiveKeys(): array
    {
        if (! Schema::hasTable('system_modules')) {
            return collect(self::DEFAULT_MODULES)->pluck('is_active', 'key')->toArray();
        }

        $this->ensureDefaultsSeeded();

        return SystemModule::all()->pluck('is_active', 'key')->toArray();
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
