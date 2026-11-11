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
        // 1. Ubah enum status_warga dan target_warga menjadi string agar fleksibel dan mendukung 'Tetap'
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `penduduk` MODIFY COLUMN `status_warga` VARCHAR(50) NOT NULL DEFAULT 'Tetap'");
            if (Schema::hasTable('tarif_iuran')) {
                DB::statement("ALTER TABLE `tarif_iuran` MODIFY COLUMN `target_warga` VARCHAR(50) NOT NULL DEFAULT 'Semua'");
            }
        }

        // 2. Tambah kolom sensus penduduk jika belum ada
        Schema::table('penduduk', function (Blueprint $table) {
            if (! Schema::hasColumn('penduduk', 'nik')) {
                $table->string('nik', 16)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('penduduk', 'no_kk')) {
                $table->string('no_kk', 16)->nullable()->index()->after('nik');
            }
            if (! Schema::hasColumn('penduduk', 'tempat_lahir')) {
                $table->string('tempat_lahir', 100)->nullable()->after('nama_lengkap');
            }
            if (! Schema::hasColumn('penduduk', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            }
            if (! Schema::hasColumn('penduduk', 'jenis_kelamin')) {
                $table->string('jenis_kelamin', 20)->nullable()->after('tanggal_lahir');
            }
            if (! Schema::hasColumn('penduduk', 'agama')) {
                $table->string('agama', 30)->nullable()->after('jenis_kelamin');
            }
            if (! Schema::hasColumn('penduduk', 'status_perkawinan')) {
                $table->string('status_perkawinan', 30)->nullable()->after('agama');
            }
            if (! Schema::hasColumn('penduduk', 'pekerjaan')) {
                $table->string('pekerjaan', 100)->nullable()->after('status_perkawinan');
            }
            if (! Schema::hasColumn('penduduk', 'hubungan_keluarga')) {
                $table->string('hubungan_keluarga', 50)->nullable()->after('pekerjaan');
            }
            if (! Schema::hasColumn('penduduk', 'alamat_ktp')) {
                $table->string('alamat_ktp', 255)->nullable()->after('status_warga');
            }
            if (! Schema::hasColumn('penduduk', 'alamat_domisili')) {
                $table->string('alamat_domisili', 255)->nullable()->after('alamat_ktp');
            }
            if (! Schema::hasColumn('penduduk', 'foto_ktp')) {
                $table->string('foto_ktp', 255)->nullable()->after('no_hp');
            }
        });

        // 3. Sinkronkan alamat awal dan ubah 'Lokal' menjadi 'Tetap'
        DB::table('penduduk')->update([
            'alamat_domisili' => DB::raw('alamat_rumah'),
            'alamat_ktp' => DB::raw('alamat_rumah'),
        ]);

        DB::table('penduduk')->where('status_warga', 'Lokal')->update([
            'status_warga' => 'Tetap',
        ]);

        if (Schema::hasTable('tarif_iuran')) {
            DB::table('tarif_iuran')->where('target_warga', 'Lokal')->update([
                'target_warga' => 'Tetap',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $table->dropColumn([
                'nik',
                'no_kk',
                'tempat_lahir',
                'tanggal_lahir',
                'jenis_kelamin',
                'agama',
                'status_perkawinan',
                'pekerjaan',
                'hubungan_keluarga',
                'alamat_ktp',
                'alamat_domisili',
                'foto_ktp',
            ]);
        });

        DB::table('penduduk')->where('status_warga', 'Tetap')->update([
            'status_warga' => 'Lokal',
        ]);

        if (Schema::hasTable('tarif_iuran')) {
            DB::table('tarif_iuran')->where('target_warga', 'Tetap')->update([
                'target_warga' => 'Lokal',
            ]);
        }
    }
};
