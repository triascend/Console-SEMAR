<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_iuran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tarif', 100);
            $table->decimal('nominal', 12, 2);
            $table->enum('target_warga', ['Lokal', 'Pendatang', 'Semua', 'Khusus'])->default('Semua');
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_iuran');
    }
};
