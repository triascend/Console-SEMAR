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
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique()->index();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general')->index();
            $table->timestamps();
        });

        // Seed initial default values
        \Illuminate\Support\Facades\DB::table('app_settings')->insert([
            ['key' => 'app_name', 'value' => 'SEMAR', 'group' => 'branding', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'app_tagline', 'value' => 'by Triascend', 'group' => 'branding', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'app_tagline_bottom', 'value' => 'SISTEM INFORMASI WARGA', 'group' => 'branding', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'app_logo', 'value' => null, 'group' => 'branding', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
