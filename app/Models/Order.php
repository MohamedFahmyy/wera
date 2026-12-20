<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Scopes\PosOrderFalse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Order extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'order_status' => OrderStatus::class,
        'payment_method' => PaymentMethod::class,
        'payment_status' => PaymentStatus::class,
        'status_changed_at' => 'datetime',
        'risk_flags' => 'array',
    ];

    protected static ?bool $hasOrderProductSkuColumn = null;

    protected static ?float $orderProductSkuColumnCheckedAt = null;

    protected const ORDER_PRODUCT_SKU_CACHE_TTL_SECONDS = 60.0;

    /**
     * Memoize the `order_products.sku` schema check with a short TTL so
     * repeated relationship calls avoid repeated INFORMATION_SCHEMA queries
     * while long-running queue workers refresh automatically after deploys.
     */
    protected static function hasOrderProductSkuColumn(): bool
    {
        $now = microtime(true);

        if (
            self::$hasOrderProductSkuColumn === null
            || self::$orderProductSkuColumnCheckedAt === null
            || ($now - self::$orderProductSkuColumnCheckedAt) >= self::ORDER_PRODUCT_SKU_CACHE_TTL_SECONDS
        ) {
            self::$hasOrderProductSkuColumn = Schema::hasColumn('order_products', 'sku');
            self::$orderProductSkuColumnCheckedAt = $now;
        }

        return self::$hasOrderProductSkuColumn;
    }

    public static function resetOrderProductSkuColumnCache(): void
    {
        self::$hasOrderProductSkuColumn = null;
        self::$orderProductSkuColumnCheckedAt = null;
    }

    /**
     * Get all of the products for the Order.
     */
    public function products(): BelongsToMany
    {
        $pivotColumns = ['quantity', 'color', 'unit', 'size', 'price'];

        if (self::hasOrderProductSkuColumn()) {
            $pivotColumns[] = 'sku';
        }
        return $this->belongsToMany(Product::class, 'order_products')->withPivot($pivotColumns)->withoutGlobalScopes();
    }

    /**
     * Get all of the vat taxes for the Order.
     */
    public function vatTaxes(): HasMany
    {
        return $this->hasMany(OrderVatTax::class, 'order_id');
    }

    /**
     * Get the customer that owns the Order.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Get the shop for the Order.
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'shop_id');
    }

    /**
     * Get the coupon for the Order.
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id')->withTrashed();
    }

    /**
     * Get the address for the Order.
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    /**
     * Get the payments for the Order.
     */
    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'order_payments');
    }

    /**
     * Get the driver order for the Order.
     */
    public function driverOrder(): BelongsTo
    {
        return $this->belongsTo(DriverOrder::class, 'id', 'order_id');
    }

    /**
     * apply global scope
     */
    protected static function booted()
    {
        static::addGlobalScope(new PosOrderFalse);
    }

    protected static function boot()
    {
        parent::boot();

        // When the status last moved: an order sitting in one status too long is "stuck".
        static::creating(function (self $order) {
            $order->status_changed_at ??= now();
        });

        static::updating(function (self $order) {
            if ($order->isDirty('order_status')) {
                $order->status_changed_at = now();
            }
        });

        static::created(function (self $order) {
            self::forgetOrderCounts($order->shop_id);

            // Repeated or risky orders get flagged for the admin. The products are attached after
            // the order row is created (no transaction), so check once they are surely saved:
            // after the web response, or 20 seconds later elsewhere.
            if (\App\Support\Automations::enabled('admin_order_risk')) {
                if (app()->runningInConsole()) {
                    \App\Jobs\CheckOrderRiskJob::dispatch($order->id)->delay(now()->addSeconds(20));
                } else {
                    \App\Jobs\CheckOrderRiskJob::dispatchAfterResponse($order->id);
                }
            }
        });

        static::updated(function (self $order) {
            self::forgetOrderCounts($order->shop_id);

            // Every status writer (admin, shop, seller, rider, courier, cancel) passes through here.
            if ($order->wasChanged('order_status')) {
                \App\Services\WhatsAppNotifier::orderStatusChanged($order);

                // The shop marked the order ready: offer it to the nearest free rider (if turned on).
                if (($order->getAttributes()['order_status'] ?? null) === \App\Services\RiderAutoAssigner::TRIGGER_STATUS->value) {
                    \App\Jobs\AutoAssignRiderJob::dispatch($order->id)->afterCommit();
                }
            }
        });

        static::deleted(function (self $order) {
            self::forgetOrderCounts($order->shop_id);
        });
    }

    /**
     * The sidebar order counts (AppServiceProvider) are cached per shop, plus one set for the admin.
     * A changed order clears its own shop's set and the admin's; the rest stay cached.
     */
    public static function forgetOrderCounts(?int $shopId): void
    {
        foreach ([self::orderCountKeys(true, null), self::orderCountKeys(false, $shopId)] as $keys) {
            foreach ($keys as $key) {
                Cache::forget($key);
            }
        }
    }

    /**
     * Makes every shop's counts load fresh, for a change that touches all of them (settings).
     * The keys carry this version; the old ones simply expire.
     */
    public static function flushOrderCounts(): void
    {
        Cache::forever('order_counts_version', (int) Cache::get('order_counts_version', 0) + 1);
    }

    /** Key prefix for the cached counts: the admin's, or one shop's own. */
    public static function orderCountsPrefix(bool $admin, ?int $shopId): string
    {
        $version = (int) Cache::get('order_counts_version', 0);

        return ($admin ? 'admin_' : 'shop_'.($shopId ?? 0).'_')."v{$version}_";
    }

    /** Every count key for the admin or one shop: "all" plus one per status. */
    public static function orderCountKeys(bool $admin, ?int $shopId): array
    {
        $prefix = self::orderCountsPrefix($admin, $shopId);
        $keys = ["{$prefix}all_orders"];

        foreach (OrderStatus::cases() as $status) {
            $keys[] = "{$prefix}status_".\Illuminate\Support\Str::camel($status->value);
        }

        return $keys;
    }

     public function productStockOuts(): ?HasMany
    {
        if (function_exists('module_exists') && module_exists('Purchase')) {
            return $this->hasMany(\Modules\Purchase\App\Models\ProductStockOut::class);
        }
        return null;
    }
    public function scopeCompleted($query)
    {
        return $query->where('order_status','Delivered');
    }
    public function scopeCancelled($query)
    {
        return $query->where('order_status','Cancelled');
    }
}
