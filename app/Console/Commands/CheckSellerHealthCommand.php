<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Notification as AppNotification;
use App\Models\Order;
use App\Models\ReturnOrder;
use App\Models\Shop;
use App\Services\AdminNotifier;
use App\Support\Automations;
use Illuminate\Console\Command;

/**
 * Weekly: each shop's last 30 days. A shop with too many cancelled orders, returns or late
 * deliveries is flagged (shops.health), the shop is told, and the admin gets the list.
 * Shops with fewer than 5 orders are not judged.
 */
class CheckSellerHealthCommand extends Command
{
    protected $signature = 'admin:seller-health';

    protected $description = 'Flag shops with too many cancellations, returns or late deliveries';

    private const DAYS = 30;

    private const MIN_ORDERS = 5;

    private const LATE_SHARE = 30;

    public function handle(): int
    {
        if (! Automations::enabled('admin_seller_health')) {
            return self::SUCCESS;
        }

        $flagged = collect();

        Shop::query()->whereHas('user')->chunkById(100, function ($shops) use (&$flagged) {
            foreach ($shops as $shop) {
                $health = self::health($shop);
                $shop->forceFill(['health' => $health, 'health_checked_at' => now()])->saveQuietly();

                if ($health['flags']) {
                    $flagged->push([$shop, $health]);

                    AppNotification::create([
                        'title' => __('Your shop needs attention'),
                        'content' => __('In the last :days days: :issues. Keeping these low keeps your shop visible to customers.', [
                            'days' => self::DAYS, 'issues' => self::describe($health),
                        ]),
                        'icon' => 'bi-graph-down-arrow',
                        'type' => 'danger',
                        'shop_id' => $shop->id,
                    ]);
                }
            }
        });

        if ($flagged->isNotEmpty()) {
            $list = $flagged->take(10)->map(fn ($row) => $row[0]->name.' ('.self::describe($row[1]).')')->implode('; ');

            AdminNotifier::notify(
                'admin_seller_health', 0, now()->format('o-\WW'),
                trans_choice(':count shop needs attention|:count shops need attention', $flagged->count(), ['count' => $flagged->count()]),
                $list.($flagged->count() > 10 ? ' '.__('and :count more', ['count' => $flagged->count() - 10]) : ''),
                route('admin.shop.index'),
                'danger',
            );
        }

        $this->info("Shops flagged: {$flagged->count()}");

        return self::SUCCESS;
    }

    /** @return array{orders: int, cancel_rate: ?int, return_rate: ?int, late_rate: ?int, flags: array<int, string>} */
    public static function health(Shop $shop): array
    {
        $since = now()->subDays(self::DAYS);
        $orders = Order::query()->where('shop_id', $shop->id)->where('created_at', '>=', $since);

        $total = (clone $orders)->count();
        $cancelled = (clone $orders)->where('order_status', OrderStatus::CANCELLED->value)->count();
        $delivered = (clone $orders)->where('order_status', OrderStatus::DELIVERED->value)->whereNotNull('delivered_at')->get(['created_at', 'delivered_at']);
        $returns = ReturnOrder::where('shop_id', $shop->id)->where('created_at', '>=', $since)->count();
        $lateDays = Automations::value('admin_seller_late_days');
        $late = $delivered->filter(fn ($o) => $o->created_at->diffInDays($o->delivered_at) > $lateDays)->count();

        $pct = fn (int $part, int $whole) => $whole > 0 ? (int) round($part * 100 / $whole) : null;
        $health = [
            'orders' => $total,
            'cancel_rate' => $pct($cancelled, $total),
            'return_rate' => $pct($returns, $delivered->count()),
            'late_rate' => $pct($late, $delivered->count()),
            'flags' => [],
        ];

        if ($total < self::MIN_ORDERS) {
            return $health;
        }

        if ($health['cancel_rate'] !== null && $health['cancel_rate'] >= Automations::value('admin_seller_cancel_rate')) {
            $health['flags'][] = 'many_cancellations';
        }
        if ($health['return_rate'] !== null && $health['return_rate'] >= Automations::value('admin_seller_return_rate')) {
            $health['flags'][] = 'many_returns';
        }
        if ($health['late_rate'] !== null && $health['late_rate'] >= self::LATE_SHARE) {
            $health['flags'][] = 'late_deliveries';
        }

        return $health;
    }

    public static function describe(array $health): string
    {
        return collect($health['flags'])->map(fn ($flag) => match ($flag) {
            'many_cancellations' => __(':rate% cancelled', ['rate' => $health['cancel_rate']]),
            'many_returns' => __(':rate% returned', ['rate' => $health['return_rate']]),
            'late_deliveries' => __(':rate% delivered late', ['rate' => $health['late_rate']]),
            default => $flag,
        })->implode(', ');
    }
}
