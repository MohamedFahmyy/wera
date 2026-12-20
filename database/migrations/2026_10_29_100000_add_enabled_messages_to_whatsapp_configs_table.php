<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_configs') && ! Schema::hasColumn('whatsapp_configs', 'enabled_messages')) {
            Schema::table('whatsapp_configs', function (Blueprint $table) {
                // on/off per customer message, e.g. {"order_placed": false}; a missing key means on
                $table->json('enabled_messages')->nullable()->after('templates');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('whatsapp_configs', 'enabled_messages')) {
            Schema::table('whatsapp_configs', function (Blueprint $table) {
                $table->dropColumn('enabled_messages');
            });
        }
    }
};
