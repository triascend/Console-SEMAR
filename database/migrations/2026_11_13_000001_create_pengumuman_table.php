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
        if (! Schema::hasTable('pengumuman')) {
            Schema::create('pengumuman', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
                $table->string('judul', 150);
                $table->string('kategori', 50)->default('Umum'); // Umum, Kerja Bakti, Posyandu, Ronda, Bansos, Keuangan, Darurat
                $table->text('isi');
                $table->string('lampiran_gambar', 255)->nullable();
                $table->date('tanggal_kegiatan')->nullable();
                $table->string('lokasi_kegiatan', 150)->nullable();
                $table->string('kontak_pic', 100)->nullable();
                $table->boolean('is_pinned')->default(false);
                $table->boolean('is_aktif')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};

