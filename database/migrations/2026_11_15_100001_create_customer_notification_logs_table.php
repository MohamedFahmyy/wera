<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            // The thing the message is about (cart, product, order ...); 0 when there is none.
            $table->unsignedBigInteger('ref_id')->default(0);
            // Sent again only when a new cycle starts, e.g. a second price drop.
            $table->string('cycle', 50)->default('');
            $table->json('channels')->nullable();
            $table->string('status', 20)->default('sent');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'type', 'ref_id', 'cycle'], 'customer_notification_dedupe');
            $table->index(['type', 'status', 'sent_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('automation_notifications')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('automation_notifications');
        });

        Schema::dropIfExists('customer_notification_logs');
    }
};
