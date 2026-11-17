<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('iuran_warga')) {
            Schema::table('iuran_warga', function (Blueprint $table) {
                if (! Schema::hasColumn('iuran_warga', 'bulan')) {
                    $table->unsignedTinyInteger('bulan')->nullable()->after('penduduk_id');
                }
                if (! Schema::hasColumn('iuran_warga', 'tahun')) {
                    $table->unsignedSmallInteger('tahun')->nullable()->after('bulan');
                }
                if (! Schema::hasColumn('iuran_warga', 'tarif_iuran_id')) {
                    $table->unsignedBigInteger('tarif_iuran_id')->nullable()->after('penduduk_id');
                }
                if (! Schema::hasColumn('iuran_warga', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable();
                }
                if (! Schema::hasColumn('iuran_warga', 'keuangan_id')) {
                    $table->unsignedBigInteger('keuangan_id')->nullable();
                }
            });

            // Sinkronkan data jika ada baris data lama
            if (Schema::hasColumn('iuran_warga', 'periode_bulan') && Schema::hasColumn('iuran_warga', 'bulan')) {
                DB::statement('UPDATE iuran_warga SET bulan = periode_bulan WHERE bulan IS NULL AND periode_bulan IS NOT NULL');
            }
            if (Schema::hasColumn('iuran_warga', 'periode_tahun') && Schema::hasColumn('iuran_warga', 'tahun')) {
                DB::statement('UPDATE iuran_warga SET tahun = periode_tahun WHERE tahun IS NULL AND periode_tahun IS NOT NULL');
            }
            if (Schema::hasColumn('iuran_warga', 'tarif_id') && Schema::hasColumn('iuran_warga', 'tarif_iuran_id')) {
                DB::statement('UPDATE iuran_warga SET tarif_iuran_id = tarif_id WHERE tarif_iuran_id IS NULL AND tarif_id IS NOT NULL');
            }
        }
    }

    public function down(): void
    {
        // Safe no-op down to prevent data loss
    }
};
