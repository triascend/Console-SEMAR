<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            if (! Schema::hasColumn('penduduk', 'pendidikan_terakhir')) {
                $table->string('pendidikan_terakhir', 50)->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'golongan_darah')) {
                $table->string('golongan_darah', 10)->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'nama_pemilik_hunian')) {
                $table->string('nama_pemilik_hunian', 100)->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'no_hp_pemilik')) {
                $table->string('no_hp_pemilik', 25)->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'tanggal_mulai_menetap')) {
                $table->date('tanggal_mulai_menetap')->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'alasan_menetap')) {
                $table->string('alasan_menetap', 100)->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'status_aktif')) {
                $table->string('status_aktif', 30)->default('Aktif')->index();
            }
            if (! Schema::hasColumn('penduduk', 'catatan')) {
                $table->text('catatan')->nullable();
            }
            if (! Schema::hasColumn('penduduk', 'foto_kk')) {
                $table->string('foto_kk', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach ([
                'pendidikan_terakhir',
                'golongan_darah',
                'nama_pemilik_hunian',
                'no_hp_pemilik',
                'tanggal_mulai_menetap',
                'alasan_menetap',
                'status_aktif',
                'catatan',
                'foto_kk',
            ] as $col) {
                if (Schema::hasColumn('penduduk', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
