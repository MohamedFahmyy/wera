<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\GeneraleSetting;
use App\Models\Product;
use App\Models\Scopes\PreOderProduct;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stock numbers for a shop, computed from its own orders:
 *  - how many units a product sells per day (last N days, cancelled orders excluded);
 *  - how many days of stock are left at that pace;
 *  - which products have stock but are not selling.
 */
class StockInsights
{
    /**
     * Products that need restocking: at or below the admin's low-stock quantity, or running
     * out within `warn_days_left` days at the current pace. Fastest to run out first.
     *
     * @return Collection<int, array{id: int, name: string, quantity: int, per_day: float, days_left: ?int}>
     */
    public static function lowStock(Shop $shop): Collection
    {
        $setting = GeneraleSetting::first();
        $threshold = $setting?->low_stock_alert ? (int) $setting->low_stock_alert_quantity : null;
        $warnDays = (int) config('seller_automation.warn_days_left', 7);
        $days = max(1, (int) config('seller_automation.forecast_days', 30));
        $sold = self::soldPerProduct($shop->id, $days);

        return self::products($shop)
            ->where('is_digital', false)
            ->get(['id', 'name', 'quantity'])
            ->map(function (Product $product) use ($sold, $days) {
                $perDay = ($sold[$product->id] ?? 0) / $days;

                return [
                    'id' => $product->id,
                    'name' => (string) $product->name,
                    'quantity' => (int) $product->quantity,
                    'per_day' => round($perDay, 2),
                    // null = not selling, so no estimate.
                    'days_left' => $perDay > 0 ? (int) floor(max(0, $product->quantity) / $perDay) : null,
                ];
            })
            ->filter(fn ($p) => ($threshold !== null && $p['quantity'] <= $threshold)
                || ($p['days_left'] !== null && $p['days_left'] <= $warnDays))
            ->sortBy(fn ($p) => [$p['days_left'] ?? PHP_INT_MAX, $p['quantity']])
            ->values();
    }

    /**
     * Products with stock that sold at most `max_sold` units in the last `days` days.
     * Products newer than the window are left out: they have not had a fair chance yet.
     * Each row gets `sold` (units in the window) and `last_sold_at`.
     */
    public static function slowMovingQuery(Shop $shop, ?int $days = null, ?int $maxSold = null): Builder
    {
        $days ??= (int) config('seller_automation.slow_moving.days', 30);
        $maxSold ??= (int) config('seller_automation.slow_moving.max_sold', 0);
        $since = now()->subDays($days);

        $soldInWindow = DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.shop_id', $shop->id)
            ->where('orders.order_status', '!=', OrderStatus::CANCELLED->value)
            ->where('orders.created_at', '>=', $since)
            ->groupBy('order_products.product_id')
            ->select('order_products.product_id', DB::raw('sum(order_products.quantity) as sold'));

        $lastSale = DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.shop_id', $shop->id)
            ->where('orders.order_status', '!=', OrderStatus::CANCELLED->value)
            ->groupBy('order_products.product_id')
            ->select('order_products.product_id', DB::raw('max(orders.created_at) as last_sold_at'));

        return self::products($shop)
            ->where('products.quantity', '>', 0)
            ->where('products.created_at', '<=', $since)
            ->leftJoinSub($soldInWindow, 'sw', 'sw.product_id', '=', 'products.id')
            ->leftJoinSub($lastSale, 'ls', 'ls.product_id', '=', 'products.id')
            ->whereRaw('coalesce(sw.sold, 0) <= ?', [$maxSold])
            ->select('products.*', DB::raw('coalesce(sw.sold, 0) as sold'), 'ls.last_sold_at')
            // Most money tied up first: biggest stock value at the top.
            ->orderByRaw('products.quantity * products.price desc');
    }

    /** product_id => units sold in the last $days days (cancelled orders excluded). */
    public static function soldPerProduct(int $shopId, int $days): array
    {
        return DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.shop_id', $shopId)
            ->where('orders.order_status', '!=', OrderStatus::CANCELLED->value)
            ->where('orders.created_at', '>=', now()->subDays($days))
            ->groupBy('order_products.product_id')
            ->select('order_products.product_id', DB::raw('sum(order_products.quantity) as sold'))
            ->pluck('sold', 'product_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** "Red shirt: 12 left (~4 days); Blue cap: 0 left" - for WhatsApp and the panel. */
    public static function summary(Collection $items, int $limit = 5): string
    {
        $lines = $items->take($limit)->map(function ($p) {
            $text = $p['name'].': '.__(':count left', ['count' => $p['quantity']]);

            return $p['days_left'] !== null && $p['quantity'] > 0
                ? $text.' '.__('(~:days days)', ['days' => $p['days_left']])
                : $text;
        });

        $more = $items->count() - $limit;

        return $lines->implode('; ').($more > 0 ? ' '.__('and :count more', ['count' => $more]) : '');
    }

    /** The shop's active, approved products (pre-orders included, deleted excluded). */
    private static function products(Shop $shop): Builder
    {
        return Product::query()
            ->withoutGlobalScope(PreOderProduct::class)
            ->where('products.shop_id', $shop->id)
            ->where('products.is_active', true)
            ->where('products.is_approve', true);
    }
}
