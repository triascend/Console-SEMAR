<?php

use App\Support\SemarCrypto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penduduk')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `penduduk` MODIFY COLUMN `nik` VARCHAR(255) NULL');
            DB::statement('ALTER TABLE `penduduk` MODIFY COLUMN `no_kk` VARCHAR(255) NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE penduduk ALTER COLUMN nik TYPE TEXT');
            DB::statement('ALTER TABLE penduduk ALTER COLUMN no_kk TYPE TEXT');
        }

        Schema::table('penduduk', function (Blueprint $table) {
            if (! Schema::hasColumn('penduduk', 'nik_hash')) {
                $table->string('nik_hash', 64)->nullable()->index();
            }
            if (! Schema::hasColumn('penduduk', 'no_kk_hash')) {
                $table->string('no_kk_hash', 64)->nullable()->index();
            }
        });

        // Enkripsi seluruh NIK & No KK plaintext yang sudah ada menjadi format ENC:...
        // serta isi kolom blind-index nik_hash & no_kk_hash agar kompatibel penuh antara Mobile & Web
        DB::table('penduduk')
            ->select(['id', 'nik', 'no_kk'])
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $updates = [];

                    if ($row->nik !== null && trim((string) $row->nik) !== '') {
                        $plainNik = SemarCrypto::decrypt((string) $row->nik);
                        $updates['nik_hash'] = SemarCrypto::hashIndex($plainNik);
                        if (! SemarCrypto::isEncrypted((string) $row->nik)) {
                            $updates['nik'] = SemarCrypto::encrypt($plainNik);
                        }
                    }

                    if ($row->no_kk !== null && trim((string) $row->no_kk) !== '') {
                        $plainKk = SemarCrypto::decrypt((string) $row->no_kk);
                        $updates['no_kk_hash'] = SemarCrypto::hashIndex($plainKk);
                        if (! SemarCrypto::isEncrypted((string) $row->no_kk)) {
                            $updates['no_kk'] = SemarCrypto::encrypt($plainKk);
                        }
                    }

                    if (! empty($updates)) {
                        DB::table('penduduk')->where('id', $row->id)->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('penduduk')) {
            Schema::table('penduduk', function (Blueprint $table) {
                if (Schema::hasColumn('penduduk', 'nik_hash')) {
                    $table->dropColumn('nik_hash');
                }
                if (Schema::hasColumn('penduduk', 'no_kk_hash')) {
                    $table->dropColumn('no_kk_hash');
                }
            });
        }
    }
};
