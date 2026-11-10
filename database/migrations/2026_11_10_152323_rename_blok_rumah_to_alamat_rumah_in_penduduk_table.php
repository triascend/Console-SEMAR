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
        Schema::table('penduduk', function (Blueprint $table) {
            $table->renameColumn('blok_rumah', 'alamat_rumah');
        });

        Schema::table('penduduk', function (Blueprint $table) {
            $table->string('alamat_rumah', 255)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $table->string('alamat_rumah', 20)->change();
        });

        Schema::table('penduduk', function (Blueprint $table) {
            $table->renameColumn('alamat_rumah', 'blok_rumah');
        });
    }
};
