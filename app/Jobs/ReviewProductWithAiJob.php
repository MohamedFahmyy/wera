<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\ProductAiReviewer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class ReviewProductWithAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int $productId) {}

    public function handle(): void
    {
        $product = Product::query()->withoutGlobalScopes()->find($this->productId);

        // Only products still waiting for approval are worth a paid check.
        if ($product && ! $product->is_approve) {
            ProductAiReviewer::review($product);
        }
    }
}
