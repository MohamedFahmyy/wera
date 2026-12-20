<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Advertisements rendered inside a product grid, in place of product cards.
 *
 * Distinct from `ads`, which are standalone home-page banners: these are
 * placed at a position within a listing and sized in grid cells, so the
 * storefront can weave them between products rather than stacking them above.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grid_advertisements', function (Blueprint $table) {
            $table->id();

            // Which home page grid the ad belongs to.
            $table->string('section_key')->default('all_products');

            // The discounted product this ad promotes. Nullable: a plain
            // banner with no offer behind it stays valid.
            $table->foreignIdFor(Product::class)->nullable()->constrained()->nullOnDelete();

            // When on, the ad is only served while its product really carries
            // a discount -- the guard against advertising an expired offer.
            $table->boolean('require_discount')->default(true);

            $table->string('title')->nullable();
            $table->string('description')->nullable();
            $table->string('banner')->nullable();
            // Served below 576px, where a wide desktop creative would be
            // cropped to nothing in a two-column grid.
            $table->string('mobile_banner')->nullable();
            $table->string('cta_text')->nullable();
            $table->string('cta_url')->nullable();

            // How many product cards precede it, and how many cells it covers.
            $table->unsignedInteger('position')->default(0);
            $table->unsignedTinyInteger('column_span')->default(1);
            $table->unsignedTinyInteger('row_span')->default(1);

            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['section_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grid_advertisements');
    }
};
