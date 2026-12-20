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
        if (! Schema::hasColumn('generate_settings', 'default_phone_code')) {
            Schema::table('generate_settings', function (Blueprint $table) {
                $table->string('default_phone_code', 10)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('generate_settings', 'default_phone_code')) {
            Schema::table('generate_settings', function (Blueprint $table) {
                $table->dropColumn('default_phone_code');
            });
        }
    }
};
