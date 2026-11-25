<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            if (Schema::hasTable('rts')) {
                DB::statement('ALTER TABLE rts ALTER COLUMN nama_rt TYPE VARCHAR(100);');
                DB::statement('ALTER TABLE rts ALTER COLUMN nama_rw TYPE VARCHAR(50);');
                DB::statement('ALTER TABLE rts ALTER COLUMN kelurahan TYPE VARCHAR(100);');
                DB::statement('ALTER TABLE rts ALTER COLUMN kecamatan TYPE VARCHAR(100);');
                DB::statement('ALTER TABLE rts ALTER COLUMN kota TYPE VARCHAR(100);');
                DB::statement('ALTER TABLE rts ALTER COLUMN provinsi TYPE VARCHAR(100);');
                DB::statement('ALTER TABLE rts ALTER COLUMN no_hp_ketua_rt TYPE VARCHAR(30);');
            }

            if (Schema::hasTable('users')) {
                DB::statement('ALTER TABLE users ALTER COLUMN rt TYPE VARCHAR(50);');
                DB::statement('ALTER TABLE users ALTER COLUMN no_hp TYPE VARCHAR(30);');
            }
        } elseif ($driver === 'mysql') {
            if (Schema::hasTable('rts')) {
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `nama_rt` VARCHAR(100);');
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `nama_rw` VARCHAR(50);');
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `kelurahan` VARCHAR(100);');
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `kecamatan` VARCHAR(100);');
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `kota` VARCHAR(100);');
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `provinsi` VARCHAR(100);');
                DB::statement('ALTER TABLE `rts` MODIFY COLUMN `no_hp_ketua_rt` VARCHAR(30);');
            }

            if (Schema::hasTable('users')) {
                DB::statement('ALTER TABLE `users` MODIFY COLUMN `rt` VARCHAR(50);');
                DB::statement('ALTER TABLE `users` MODIFY COLUMN `no_hp` VARCHAR(30);');
            }
        }
    }

    public function down(): void
    {
        // Reversible if needed
    }
};
