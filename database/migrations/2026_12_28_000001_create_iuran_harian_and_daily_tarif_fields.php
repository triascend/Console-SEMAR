<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tarif_iuran')) {
            Schema::table('tarif_iuran', function (Blueprint $table) {
                if (! Schema::hasColumn('tarif_iuran', 'jenis_periode')) {
                    $table->string('jenis_periode', 20)->default('bulanan')->index();
                }
            });

            DB::table('tarif_iuran')
                ->whereNull('jenis_periode')
                ->update(['jenis_periode' => 'bulanan']);
        }

        if (Schema::hasTable('penduduk')) {
            Schema::table('penduduk', function (Blueprint $table) {
                if (! Schema::hasColumn('penduduk', 'tarif_harian_id')) {
                    $table->foreignId('tarif_harian_id')
                        ->nullable()
                        ->constrained('tarif_iuran')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('penduduk', 'nominal_harian_custom')) {
                    $table->decimal('nominal_harian_custom', 12, 2)->nullable();
                }

                if (! Schema::hasColumn('penduduk', 'catatan_harian_custom')) {
                    $table->string('catatan_harian_custom', 255)->nullable();
                }
            });
        }

        if (! Schema::hasTable('iuran_harian')) {
            Schema::create('iuran_harian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->cascadeOnDelete();
                $table->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
                $table->foreignId('tarif_iuran_id')->nullable()->constrained('tarif_iuran')->nullOnDelete();
                $table->date('tanggal');
                $table->unsignedTinyInteger('hari');
                $table->unsignedTinyInteger('bulan');
                $table->unsignedSmallInteger('tahun');
                $table->decimal('nominal', 12, 2);
                $table->string('status', 20)->default('Lunas');
                $table->string('metode_pembayaran', 30)->nullable();
                $table->date('tanggal_bayar')->nullable();
                $table->string('nomor_kwitansi', 40)->nullable()->index();
                $table->string('catatan', 255)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('keuangan_id')->nullable()->constrained('keuangan')->nullOnDelete();
                $table->timestamps();

                $table->unique(['penduduk_id', 'tanggal'], 'iuran_harian_penduduk_tanggal_unique');
                $table->index(['rt_id', 'tahun', 'bulan'], 'iuran_harian_rt_periode_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('iuran_harian');

        if (Schema::hasTable('penduduk')) {
            Schema::table('penduduk', function (Blueprint $table) {
                if (Schema::hasColumn('penduduk', 'tarif_harian_id')) {
                    $table->dropConstrainedForeignId('tarif_harian_id');
                }
                if (Schema::hasColumn('penduduk', 'nominal_harian_custom')) {
                    $table->dropColumn('nominal_harian_custom');
                }
                if (Schema::hasColumn('penduduk', 'catatan_harian_custom')) {
                    $table->dropColumn('catatan_harian_custom');
                }
            });
        }

        if (Schema::hasTable('tarif_iuran') && Schema::hasColumn('tarif_iuran', 'jenis_periode')) {
            Schema::table('tarif_iuran', function (Blueprint $table) {
                $table->dropColumn('jenis_periode');
            });
        }
    }
};
