<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('role')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'rt')) {
                $table->string('rt', 10)->nullable()->default('14')->after('created_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'created_by')) {
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign(['created_by']);
                }
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('users', 'rt')) {
                $table->dropColumn('rt');
            }
        });
    }
};
