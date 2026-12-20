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
        if (! Schema::hasColumn('generate_settings', 'show_address_map')) {
            Schema::table('generate_settings', function (Blueprint $table) {
                $table->boolean('show_address_map')->default(true);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('generate_settings', 'show_address_map')) {
            Schema::table('generate_settings', function (Blueprint $table) {
                $table->dropColumn('show_address_map');
            });
        }
    }
};
