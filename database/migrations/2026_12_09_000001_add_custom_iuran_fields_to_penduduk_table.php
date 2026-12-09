<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penduduk')) {
            Schema::table('penduduk', function (Blueprint $table) {
                if (! Schema::hasColumn('penduduk', 'tarif_iuran_id')) {
                    $table->foreignId('tarif_iuran_id')
                        ->nullable()
                        ->constrained('tarif_iuran')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('penduduk', 'nominal_iuran_custom')) {
                    $table->decimal('nominal_iuran_custom', 12, 2)->nullable();
                }

                if (! Schema::hasColumn('penduduk', 'catatan_iuran_custom')) {
                    $table->string('catatan_iuran_custom', 255)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('penduduk')) {
            Schema::table('penduduk', function (Blueprint $table) {
                if (Schema::hasColumn('penduduk', 'tarif_iuran_id')) {
                    $table->dropConstrainedForeignId('tarif_iuran_id');
                }
                if (Schema::hasColumn('penduduk', 'nominal_iuran_custom')) {
                    $table->dropColumn('nominal_iuran_custom');
                }
                if (Schema::hasColumn('penduduk', 'catatan_iuran_custom')) {
                    $table->dropColumn('catatan_iuran_custom');
                }
            });
        }
    }
};
