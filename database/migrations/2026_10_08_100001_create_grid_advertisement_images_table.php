<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra slides for a multi-image grid advertisement.
 *
 * Slide one is the parent's own `banner`, so an ad that was never given extra
 * images still renders as a single still image and nothing needs backfilling.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grid_advertisement_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grid_advertisement_id')->constrained()->cascadeOnDelete();
            $table->string('banner');
            $table->string('mobile_banner')->nullable();
            // Falls back to the parent's cta_url when null, so each slide can
            // send the visitor somewhere different.
            $table->string('cta_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['grid_advertisement_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grid_advertisement_images');
    }
};
