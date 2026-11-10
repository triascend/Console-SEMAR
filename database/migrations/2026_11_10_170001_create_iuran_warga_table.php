<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iuran_warga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penduduk_id')->constrained('penduduk')->cascadeOnDelete();
            $table->foreignId('tarif_iuran_id')->constrained('tarif_iuran')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan'); // 1 - 12
            $table->unsignedSmallInteger('tahun'); // e.g. 2026
            $table->decimal('nominal', 12, 2);
            $table->enum('status', ['Lunas', 'Belum Lunas'])->default('Belum Lunas');
            $table->enum('metode_pembayaran', ['Tunai', 'Transfer'])->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->string('nomor_kwitansi', 50)->nullable()->unique();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Petugas pencatat
            $table->foreignId('keuangan_id')->nullable()->constrained('keuangan')->nullOnDelete(); // Relasi kas masuk
            $table->timestamps();

            // Cegah double billing per warga pada bulan & tahun yang sama
            $table->unique(['penduduk_id', 'bulan', 'tahun']);
            $table->index(['tahun', 'bulan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iuran_warga');
    }
};
