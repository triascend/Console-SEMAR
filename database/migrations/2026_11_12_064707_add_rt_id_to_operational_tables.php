<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Pastikan data master RT 14 ada di tabel rts
        $rt14 = DB::table('rts')->where('slug', 'rt14')->first();
        if (! $rt14) {
            $rtId = DB::table('rts')->insertGetId([
                'nama_rt' => 'RT 14',
                'nomor_rt' => '14',
                'nomor_rw' => '08',
                'nama_lingkungan' => 'Lingkungan RT 14',
                'slug' => 'rt14',
                'status_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $rtId = $rt14->id;
        }

        // 2. Tambah kolom rt_id pada tabel users
        if (! Schema::hasColumn('users', 'rt_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('rt_id')->nullable()->after('role')->constrained('rts')->nullOnDelete();
            });
        }

        // 3. Tambah kolom rt_id pada tabel penduduk
        if (! Schema::hasColumn('penduduk', 'rt_id')) {
            Schema::table('penduduk', function (Blueprint $table) {
                $table->foreignId('rt_id')->nullable()->after('id')->constrained('rts')->cascadeOnDelete();
            });
        }

        // 4. Tambah kolom rt_id pada tabel keuangan
        if (! Schema::hasColumn('keuangan', 'rt_id')) {
            Schema::table('keuangan', function (Blueprint $table) {
                $table->foreignId('rt_id')->nullable()->after('id')->constrained('rts')->cascadeOnDelete();
            });
        }

        // 5. Tambah kolom rt_id pada tabel pengaduan
        if (! Schema::hasColumn('pengaduan', 'rt_id')) {
            Schema::table('pengaduan', function (Blueprint $table) {
                $table->foreignId('rt_id')->nullable()->after('id')->constrained('rts')->cascadeOnDelete();
            });
        }

        // 6. Tambah kolom rt_id pada tabel tarif_iuran
        if (Schema::hasTable('tarif_iuran') && ! Schema::hasColumn('tarif_iuran', 'rt_id')) {
            Schema::table('tarif_iuran', function (Blueprint $table) {
                $table->foreignId('rt_id')->nullable()->after('id')->constrained('rts')->cascadeOnDelete();
            });
        }

        // 7. Tambah kolom rt_id pada tabel iuran_warga
        if (Schema::hasTable('iuran_warga') && ! Schema::hasColumn('iuran_warga', 'rt_id')) {
            Schema::table('iuran_warga', function (Blueprint $table) {
                $table->foreignId('rt_id')->nullable()->after('id')->constrained('rts')->cascadeOnDelete();
            });
        }

        // 8. Migrasikan seluruh data eksisting agar terikat ke RT 14
        DB::table('penduduk')->whereNull('rt_id')->update(['rt_id' => $rtId]);
        DB::table('keuangan')->whereNull('rt_id')->update(['rt_id' => $rtId]);
        DB::table('pengaduan')->whereNull('rt_id')->update(['rt_id' => $rtId]);

        if (Schema::hasTable('tarif_iuran')) {
            DB::table('tarif_iuran')->whereNull('rt_id')->update(['rt_id' => $rtId]);
        }
        if (Schema::hasTable('iuran_warga')) {
            DB::table('iuran_warga')->whereNull('rt_id')->update(['rt_id' => $rtId]);
        }

        // Akun non-super admin otomatis diikatkan ke RT 14
        DB::table('users')
            ->where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 'super_admin');
            })
            ->whereNull('rt_id')
            ->update(['rt_id' => $rtId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['iuran_warga', 'tarif_iuran', 'pengaduan', 'keuangan', 'penduduk', 'users'];

        foreach ($tables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'rt_id')) {
                Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                    if (DB::getDriverName() !== 'sqlite') {
                        $table->dropForeign([$tbl . '_rt_id_foreign']);
                    }
                    $table->dropColumn('rt_id');
                });
            }
        }
    }
};
