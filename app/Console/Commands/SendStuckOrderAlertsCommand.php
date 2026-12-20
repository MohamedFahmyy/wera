<?php

namespace App\Console\Commands;

use App\Models\Notification as AppNotification;
use App\Models\Order;
use App\Services\AdminNotifier;
use App\Services\CustomerNotifier;
use App\Services\StuckOrders;
use App\Support\Automations;
use Illuminate\Console\Command;

/** Hourly: orders that have newly become stuck are flagged once (per status) to the admin and the shop. */
class SendStuckOrderAlertsCommand extends Command
{
    protected $signature = 'admin:stuck-orders';

    protected $description = 'Flag orders that have stayed in one status too long';

    public function handle(): int
    {
        if (! Automations::enabled('admin_stuck_orders') || ! ($root = AdminNotifier::root())) {
            return self::SUCCESS;
        }

        $hours = Automations::value('admin_stuck_hours');
        $new = collect();

        StuckOrders::query()->with('shop')->orderBy('id')->chunkById(200, function ($orders) use ($root, $hours, &$new) {
            foreach ($orders as $order) {
                $status = (string) ($order->getAttributes()['order_status'] ?? '');

                // Once per order and status: the same order stuck again in a later status is told again.
                if (! CustomerNotifier::claim($root->id, 'admin_stuck_order', $order->id, $status)) {
                    continue;
                }
                $new->push($order);

                // The shop hears about its own order.
                if ($order->shop_id) {
                    AppNotification::create([
                        'title' => __('Order waiting'),
                        'content' => __('Order :code has been ":status" for over :hours hours.', [
                            'code' => self::code($order), 'status' => __($status), 'hours' => $hours,
                        ]),
                        'url' => route('shop.order.show', $order->id),
                        'icon' => 'bi-hourglass-split',
                        'type' => 'danger',
                        'shop_id' => $order->shop_id,
                    ]);
                }
            }
        });

        if ($new->isNotEmpty()) {
            $list = $new->take(10)->map(fn (Order $o) => self::code($o).' ('.__($o->getAttributes()['order_status']).')')->implode(', ');
            $more = $new->count() > 10 ? ' '.__('and :count more', ['count' => $new->count() - 10]) : '';

            AdminNotifier::notify(
                'admin_stuck_orders_batch', 0, now()->format('Y-m-d H'),
                trans_choice(':count order stuck|:count orders stuck', $new->count(), ['count' => $new->count()]),
                __('No status change for over :hours hours: :list', ['hours' => $hours, 'list' => $list.$more]),
                route('admin.order.index'),
                'danger',
            );
        }

        $this->info("Newly stuck orders: {$new->count()}");

        return self::SUCCESS;
    }

    private static function code(Order $order): string
    {
        return '#'.($order->prefix ?? '').$order->order_code;
    }
}
