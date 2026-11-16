<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rts')) {
            Schema::table('rts', function (Blueprint $table) {
                // Pastikan kolom web multi-RT ada
                if (! Schema::hasColumn('rts', 'slug')) {
                    $table->string('slug', 50)->nullable()->unique();
                }
                if (! Schema::hasColumn('rts', 'logo')) {
                    $table->string('logo', 255)->nullable();
                }
                if (! Schema::hasColumn('rts', 'modules')) {
                    $table->jsonb('modules')->nullable();
                }
                if (! Schema::hasColumn('rts', 'status_aktif')) {
                    $table->boolean('status_aktif')->default(true);
                }
                if (! Schema::hasColumn('rts', 'keterangan')) {
                    $table->text('keterangan')->nullable();
                }

                // Hapus kolom yang redundan sesuai kesepakatan skema terbaru
                $dropColumns = [];
                if (Schema::hasColumn('rts', 'nomor_rt')) {
                    $dropColumns[] = 'nomor_rt';
                }
                if (Schema::hasColumn('rts', 'nomor_rw')) {
                    $dropColumns[] = 'nomor_rw';
                }
                if (Schema::hasColumn('rts', 'nama_lingkungan')) {
                    $dropColumns[] = 'nama_lingkungan';
                }
                if (Schema::hasColumn('rts', 'kabupaten_kota')) {
                    $dropColumns[] = 'kabupaten_kota';
                }

                if (! empty($dropColumns)) {
                    $table->dropColumn($dropColumns);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rts')) {
            Schema::table('rts', function (Blueprint $table) {
                if (! Schema::hasColumn('rts', 'nomor_rt')) {
                    $table->string('nomor_rt', 10)->nullable();
                }
                if (! Schema::hasColumn('rts', 'nomor_rw')) {
                    $table->string('nomor_rw', 10)->nullable();
                }
                if (! Schema::hasColumn('rts', 'nama_lingkungan')) {
                    $table->string('nama_lingkungan', 100)->nullable();
                }
                if (! Schema::hasColumn('rts', 'kabupaten_kota')) {
                    $table->string('kabupaten_kota', 100)->nullable();
                }
            });
        }
    }
};
