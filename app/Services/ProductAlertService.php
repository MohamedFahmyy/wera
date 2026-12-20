<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockSubscription;
use App\Models\User;
use App\Support\WhatsAppTemplates;
use Illuminate\Support\Facades\Log;

/**
 * Turns a product change into customer alerts: "back in stock" for people who asked
 * to be told, and "price drop" for people who favorited the product.
 * Runs on the queue (ProcessProductAlertsJob) with the values from before the save.
 */
class ProductAlertService
{
    /** A price drop smaller than this percentage is not worth a message. */
    public const MIN_PRICE_DROP_PERCENT = 5;

    /**
     * @param  array{quantity?: mixed, is_active?: mixed, price?: mixed, discount_price?: mixed}  $before
     */
    public static function handle(Product $product, array $before): void
    {
        try {
            self::backInStock($product, $before);
            self::priceDrop($product, $before);
        } catch (\Throwable $e) {
            Log::error('Product alert failed: '.$e->getMessage(), ['product_id' => $product->id]);
        }
    }

    /** What the customer pays: the discount price when it is a real discount, else the price. */
    public static function effectivePrice(float $price, ?float $discountPrice): float
    {
        return ($discountPrice && $discountPrice > 0 && $discountPrice < $price) ? $discountPrice : $price;
    }

    private static function buyable(Product $product): bool
    {
        return (bool) $product->is_active && (bool) $product->is_approve && (int) $product->quantity > 0;
    }

    private static function backInStock(Product $product, array $before): void
    {
        // Fires when the product becomes buyable, whether by restock or by being switched back on.
        $wasBuyable = (bool) ($before['is_active'] ?? $product->is_active) && (int) ($before['quantity'] ?? $product->quantity) > 0;

        // Switched off: leave the waiting customers' requests alone for when it is back on.
        if ($wasBuyable || ! self::buyable($product) || ! \App\Support\Automations::enabled('back_in_stock')) {
            return;
        }

        $url = self::url($product);

        StockSubscription::query()
            ->where('product_id', $product->id)
            ->with('user')
            ->chunkById(200, function ($subscriptions) use ($product, $url) {
                foreach ($subscriptions as $subscription) {
                    $user = $subscription->user;
                    if (! $user) {
                        continue;
                    }

                    $name = self::name($user);

                    $sent = CustomerNotifier::dispatch(
                        $user,
                        WhatsAppTemplates::BACK_IN_STOCK,
                        $product->id,
                        __('Back in stock'),
                        __('Good news :name! :product is available again.', ['name' => $name, 'product' => $product->name]),
                        $url,
                        [$name, (string) $product->name],
                        cycle: (string) $subscription->id,
                    );

                    // One-shot: used up once the customer was told. A customer who turned automated
                    // messages off will never be told, so their request is dropped too.
                    if ($sent || ! ($user->automation_notifications ?? true)) {
                        $subscription->delete();
                    }
                }
            });
    }

    private static function priceDrop(Product $product, array $before): void
    {
        if (! self::buyable($product)) {
            return;
        }

        $old = self::effectivePrice((float) ($before['price'] ?? $product->price), self::floatOrNull($before['discount_price'] ?? $product->discount_price));
        $new = self::effectivePrice((float) $product->price, self::floatOrNull($product->discount_price));

        if ($old <= 0 || $new >= $old || (($old - $new) / $old * 100) < self::MIN_PRICE_DROP_PERCENT) {
            return;
        }

        $url = self::url($product);
        $priceText = showCurrency($new);
        // Same price on the same day is one message; next week's sale to the same price is a new one.
        $cycle = round($new, 2).'@'.now()->toDateString();

        $product->favorites()
            ->with('customer.user')
            ->chunkById(200, function ($favorites) use ($product, $url, $priceText, $cycle) {
                foreach ($favorites as $favorite) {
                    $user = $favorite->customer?->user;
                    if (! $user) {
                        continue;
                    }

                    $name = self::name($user);

                    CustomerNotifier::dispatch(
                        $user,
                        WhatsAppTemplates::PRICE_DROP,
                        $product->id,
                        __('Price drop'),
                        __('Hi :name, :product is now :price. Grab it before it changes.', [
                            'name' => $name, 'product' => $product->name, 'price' => $priceText,
                        ]),
                        $url,
                        [$name, (string) $product->name, $priceText],
                        cycle: $cycle,
                    );
                }
            });
    }

    private static function url(Product $product): string
    {
        return CustomerNotifier::productPath($product);
    }

    private static function name(User $user): string
    {
        $name = trim((string) $user->name);

        return $name !== '' ? $name : __('Customer');
    }

    private static function floatOrNull($value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
