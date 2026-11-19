<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabel Katalog Jenis & Harga Beli Sampah
        if (! Schema::hasTable('bank_sampah_katalog')) {
            Schema::create('bank_sampah_katalog', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
                $table->string('kategori', 50); // Plastik, Kertas & Kardus, Logam & Besi, Kaca & Botol, Minyak Jelantah, Elektronik
                $table->string('nama_item', 100); // Misal: Botol PET Bening, Kardus Bersih, Kaleng Minuman
                $table->string('satuan', 20)->default('kg'); // kg, liter, pcs
                $table->decimal('harga_per_satuan', 10, 2); // Rp / kg
                $table->text('deskripsi_syarat')->nullable(); // Misal: Botol harus dicuci & dipipihkan
                $table->string('icon', 50)->nullable();
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        // Tabel Jadwal Operasional Penimbangan Bank Sampah
        if (! Schema::hasTable('bank_sampah_jadwal')) {
            Schema::create('bank_sampah_jadwal', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
                $table->string('judul_kegiatan', 100)->default('Penimbangan Rutin Bank Sampah GR14');
                $table->date('tanggal');
                $table->time('jam_mulai')->default('08:00');
                $table->time('jam_selesai')->default('11:30');
                $table->string('lokasi', 150)->default('Pos Kamling / Balai Warga RT 14');
                $table->string('koordinator', 100)->nullable();
                $table->string('no_hp_koordinator', 20)->nullable();
                $table->text('catatan')->nullable();
                $table->enum('status', ['Akan Datang', 'Sedang Berjalan', 'Selesai', 'Dibatalkan'])->default('Akan Datang');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_sampah_jadwal');
        Schema::dropIfExists('bank_sampah_katalog');
    }
};

