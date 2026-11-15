<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_modules')) {
            Schema::table('system_modules', function (Blueprint $table) {
                if (! Schema::hasColumn('system_modules', 'order')) {
                    $table->integer('order')->default(0);
                }
                if (! Schema::hasColumn('system_modules', 'icon')) {
                    $table->string('icon', 50)->nullable()->default('cube');
                }
                if (! Schema::hasColumn('system_modules', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
            });

            // Synchronize is_active from is_enabled if exists
            if (Schema::hasColumn('system_modules', 'is_enabled')) {
                DB::statement('UPDATE system_modules SET is_active = is_enabled WHERE is_active IS NULL');
            }

            // Seed order & icons for default modules
            $moduleMeta = [
                'penduduk' => ['order' => 1, 'icon' => 'users'],
                'pengurus' => ['order' => 2, 'icon' => 'user-group'],
                'keuangan' => ['order' => 3, 'icon' => 'banknotes'],
                'pengaduan' => ['order' => 4, 'icon' => 'inbox-stack'],
                'iuran' => ['order' => 5, 'icon' => 'receipt'],
                'laporan' => ['order' => 6, 'icon' => 'document-arrow-down'],
            ];

            foreach ($moduleMeta as $key => $meta) {
                DB::table('system_modules')
                    ->where('key', $key)
                    ->update([
                        'order' => $meta['order'],
                        'icon' => $meta['icon'],
                        'is_active' => true,
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('system_modules')) {
            Schema::table('system_modules', function (Blueprint $table) {
                if (Schema::hasColumn('system_modules', 'order')) {
                    $table->dropColumn('order');
                }
                if (Schema::hasColumn('system_modules', 'icon')) {
                    $table->dropColumn('icon');
                }
                if (Schema::hasColumn('system_modules', 'is_active')) {
                    $table->dropColumn('is_active');
                }
            });
        }
    }
};
