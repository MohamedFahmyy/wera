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
        Schema::table('order_products', function (Blueprint $table) {
            $table->id()->first();
            $table->float('buying_price')->nullable()->default(0)->after('price');
            $table->timestamps();
            $table->index(['order_id', 'product_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_products', function (Blueprint $table) {
            // Restore standalone FK supporting index on order_id before dropping the composite index
            $table->index('order_id', 'order_products_order_id_foreign');
        });

        Schema::table('order_products', function (Blueprint $table) {
            $table->dropIndex(['order_id', 'product_id']);
            $table->dropIndex(['created_at']);
            $table->dropColumn('buying_price');
            $table->dropTimestamps();
            $table->dropColumn('id');
        });
    }
};
