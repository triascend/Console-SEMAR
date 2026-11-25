<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            if (! Schema::hasColumn('penduduk', 'tanggal_pindah')) {
                $table->date('tanggal_pindah')->nullable()->after('status_aktif');
            }
            if (! Schema::hasColumn('penduduk', 'alamat_pindah')) {
                $table->string('alamat_pindah', 255)->nullable()->after('tanggal_pindah');
            }
            if (! Schema::hasColumn('penduduk', 'tanggal_kematian')) {
                $table->date('tanggal_kematian')->nullable()->after('alamat_pindah');
            }
            if (! Schema::hasColumn('penduduk', 'catatan_mutasi')) {
                $table->text('catatan_mutasi')->nullable()->after('tanggal_kematian');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['tanggal_pindah', 'alamat_pindah', 'tanggal_kematian', 'catatan_mutasi'] as $col) {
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
