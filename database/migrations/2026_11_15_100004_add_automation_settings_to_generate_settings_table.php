<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generate_settings', function (Blueprint $table) {
            // Admin on/off per customer and seller automation, e.g. {"price_drop": false}. Missing = on.
            $table->json('automation_settings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('generate_settings', function (Blueprint $table) {
            $table->dropColumn('automation_settings');
        });
    }
};
