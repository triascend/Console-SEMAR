<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bank_sampah_settings')) {
            Schema::create('bank_sampah_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->unique()->constrained('rts')->cascadeOnDelete();
                $table->decimal('persen_warga', 5, 2)->default(80);
                $table->decimal('persen_pengurus', 5, 2)->default(20);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bank_sampah_kategori')) {
            Schema::create('bank_sampah_kategori', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->cascadeOnDelete();
                $table->string('nama_jenis', 100);
                $table->string('satuan', 20)->default('kg');
                $table->decimal('harga_per_satuan', 12, 2);
                $table->string('keterangan', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['rt_id', 'is_active'], 'bs_kategori_rt_active_idx');
            });
        }

        if (! Schema::hasTable('bank_sampah_kas')) {
            Schema::create('bank_sampah_kas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->cascadeOnDelete();
                $table->string('jenis_transaksi', 20); // Masuk | Keluar
                $table->string('kategori', 80);
                $table->decimal('nominal', 14, 2);
                $table->string('keterangan', 255)->nullable();
                $table->date('tanggal_transaksi');
                $table->boolean('is_auto_split')->default(false);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['rt_id', 'tanggal_transaksi'], 'bs_kas_rt_tanggal_idx');
            });
        }

        if (! Schema::hasTable('bank_sampah_setoran')) {
            Schema::create('bank_sampah_setoran', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->cascadeOnDelete();
                $table->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
                $table->string('kode_struk', 40)->index();
                $table->date('tanggal_setor');
                $table->decimal('total_berat', 10, 2)->default(0);
                $table->decimal('total_nilai', 14, 2)->default(0);
                $table->decimal('persen_warga', 5, 2);
                $table->decimal('persen_pengurus', 5, 2);
                $table->decimal('nominal_warga', 14, 2);
                $table->decimal('nominal_pengurus', 14, 2);
                $table->string('catatan', 255)->nullable();
                $table->foreignId('kas_id')->nullable()->constrained('bank_sampah_kas')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['rt_id', 'tanggal_setor'], 'bs_setoran_rt_tanggal_idx');
                $table->index(['penduduk_id'], 'bs_setoran_penduduk_idx');
            });
        }

        if (! Schema::hasTable('bank_sampah_setoran_items')) {
            Schema::create('bank_sampah_setoran_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('setoran_id')->constrained('bank_sampah_setoran')->cascadeOnDelete();
                $table->foreignId('kategori_id')->nullable()->constrained('bank_sampah_kategori')->nullOnDelete();
                $table->string('nama_jenis', 100);
                $table->string('satuan', 20)->default('kg');
                $table->decimal('berat', 10, 2);
                $table->decimal('harga_per_satuan', 12, 2);
                $table->decimal('subtotal', 14, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bank_sampah_penarikan')) {
            Schema::create('bank_sampah_penarikan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->cascadeOnDelete();
                $table->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
                $table->string('kode_penarikan', 40)->index();
                $table->date('tanggal_tarik');
                $table->decimal('nominal', 14, 2);
                $table->string('metode', 30)->default('Tunai');
                $table->string('catatan', 255)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['rt_id', 'tanggal_tarik'], 'bs_penarikan_rt_tanggal_idx');
                $table->index(['penduduk_id'], 'bs_penarikan_penduduk_idx');
            });
        }

        if (Schema::hasTable('system_modules')) {
            $exists = DB::table('system_modules')->where('key', 'bank_sampah')->exists();
            if (! $exists) {
                DB::table('system_modules')->insert([
                    'key' => 'bank_sampah',
                    'name' => 'Bank Sampah',
                    'description' => 'Penimbangan setoran sampah warga, custom bagi hasil warga & pengurus, tabungan warga, dan kas bank sampah.',
                    'is_active' => true,
                    'is_core' => false,
                    'icon' => 'recycle',
                    'order' => 7,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            Cache::forget('system_modules_global_keys');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_sampah_penarikan');
        Schema::dropIfExists('bank_sampah_setoran_items');
        Schema::dropIfExists('bank_sampah_setoran');
        Schema::dropIfExists('bank_sampah_kas');
        Schema::dropIfExists('bank_sampah_kategori');
        Schema::dropIfExists('bank_sampah_settings');

        if (Schema::hasTable('system_modules')) {
            DB::table('system_modules')->where('key', 'bank_sampah')->delete();
            Cache::forget('system_modules_global_keys');
        }
    }
};
