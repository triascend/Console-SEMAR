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
        if (! Schema::hasTable('pendaftaran_pendatang')) {
            Schema::create('pendaftaran_pendatang', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
                $table->string('kode_registrasi', 30)->unique()->index();
                $table->string('nama_lengkap', 100);
                $table->string('nik', 30)->nullable(); // Tersimpan aman untuk arsip pengurus, tidak dibagikan ke publik
                $table->string('no_hp', 25);
                $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan'])->default('Laki-laki');
                $table->string('agama', 30)->nullable();
                $table->string('pekerjaan', 100)->nullable();
                $table->enum('tipe_hunian', ['Kos', 'Kontrakan', 'Rumah Sewa', 'Keluarga/Menumpang'])->default('Kos');
                $table->string('nama_pemilik_hunian', 100)->nullable();
                $table->string('no_hp_pemilik', 25)->nullable();
                $table->text('alamat_asal');
                $table->string('alamat_domisili_rt14', 150);
                $table->string('blok_rumah', 30)->nullable();
                $table->date('tanggal_mulai_tinggal');
                $table->enum('alasan_tinggal', ['Bekerja', 'Kuliah/Sekolah', 'Usaha', 'Keluarga', 'Lainnya'])->default('Bekerja');
                $table->string('kontak_darurat_nama', 100)->nullable();
                $table->string('kontak_darurat_hp', 25)->nullable();
                $table->string('kontak_darurat_hubungan', 50)->nullable();
                $table->string('foto_identitas_path', 255)->nullable();
                $table->enum('status', ['Menunggu Verifikasi', 'Diverifikasi', 'Ditolak'])->default('Menunggu Verifikasi');
                $table->text('catatan_admin')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_pendatang');
    }
};

