<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (Schema::hasTable('keuangan')) {
            Schema::table('keuangan', function (Blueprint $table) {
                if (! Schema::hasColumn('keuangan', 'user_id')) {
                    $table->foreignId('user_id')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                }
            });

            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE keuangan ALTER COLUMN keterangan DROP NOT NULL');
            }
        }

        // Satu nomor kwitansi dapat mencakup pembayaran multi-bulan sekaligus (1 transaksi = N bulan),
        // sehingga kolom nomor_kwitansi harus berupa index biasa, bukan unique constraint.
        if (Schema::hasTable('iuran_warga') && $driver === 'pgsql') {
            DB::statement('ALTER TABLE iuran_warga DROP CONSTRAINT IF EXISTS iuran_warga_nomor_kwitansi_key');
            DB::statement('DROP INDEX IF EXISTS iuran_warga_nomor_kwitansi_key');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_iuran_warga_nomor_kwitansi ON iuran_warga (nomor_kwitansi)');
        }
    }

    public function down(): void
    {
        // Safe no-op down to preserve financial history and multi-month receipt integrity
    }
};
