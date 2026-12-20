<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\ProductAlertService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class ProcessProductAlertsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** @param  array{quantity: mixed, is_active: mixed, price: mixed, discount_price: mixed}  $before */
    public function __construct(public int $productId, public array $before) {}

    public function handle(): void
    {
        $product = Product::query()->withoutGlobalScopes()->find($this->productId);

        if ($product) {
            ProductAlertService::handle($product, $this->before);
        }
    }
}
