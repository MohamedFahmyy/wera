<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every rider an order was offered to by auto-assign, and what came of it.
        Schema::create('rider_assignment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            // offered, accepted, rejected, expired, cancelled (admin assigned by hand), no_rider
            $table->string('status', 20)->default('offered');
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->string('note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_assignment_attempts');
    }
};
