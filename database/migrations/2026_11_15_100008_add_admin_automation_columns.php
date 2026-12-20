<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // When the order last changed status: an order sitting in one status too long is "stuck".
            $table->timestamp('status_changed_at')->nullable();
            // Suspicious-order checks: ["duplicate_order", ...] and low / medium / high.
            $table->json('risk_flags')->nullable();
            $table->string('risk_level', 10)->nullable()->index();
        });

        Schema::table('shops', function (Blueprint $table) {
            // Seller health from the last 30 days: rates, counts and what needs attention.
            $table->json('health')->nullable();
            $table->timestamp('health_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['risk_level']);
            $table->dropColumn(['status_changed_at', 'risk_flags', 'risk_level']);
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn(['health', 'health_checked_at']);
        });
    }
};
