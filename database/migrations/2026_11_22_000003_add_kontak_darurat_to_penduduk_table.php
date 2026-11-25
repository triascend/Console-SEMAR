<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            if (! Schema::hasColumn('penduduk', 'kontak_darurat_nama')) {
                $table->string('kontak_darurat_nama', 100)->nullable()->after('no_hp_pemilik');
            }
            if (! Schema::hasColumn('penduduk', 'kontak_darurat_hubungan')) {
                $table->string('kontak_darurat_hubungan', 50)->nullable()->after('kontak_darurat_nama');
            }
            if (! Schema::hasColumn('penduduk', 'kontak_darurat_hp')) {
                $table->string('kontak_darurat_hp', 25)->nullable()->after('kontak_darurat_hubungan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['kontak_darurat_nama', 'kontak_darurat_hubungan', 'kontak_darurat_hp'] as $col) {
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
