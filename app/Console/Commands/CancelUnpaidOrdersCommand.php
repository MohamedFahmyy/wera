<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Notification as AppNotification;
use App\Models\Order;
use App\Services\AdminNotifier;
use App\Services\OrderCanceller;
use App\Support\Automations;
use Illuminate\Console\Command;

/**
 * Online-payment orders never paid hold stock for nobody: cancel them after the admin's
 * time limit and put the stock back. Cash orders are never touched. Off by default.
 */
class CancelUnpaidOrdersCommand extends Command
{
    protected $signature = 'admin:cancel-unpaid {--dry-run : List what would be cancelled, change nothing}';

    protected $description = 'Cancel online-payment orders left unpaid too long and put their stock back';

    public function handle(): int
    {
        if (! Automations::enabled('admin_auto_cancel_unpaid') && ! $this->option('dry-run')) {
            return self::SUCCESS;
        }

        $minutes = Automations::value('admin_unpaid_cancel_minutes');
        $cancelled = collect();

        Order::query()
            ->where('order_status', OrderStatus::PENDING->value)
            ->where('payment_status', PaymentStatus::PENDING->value)
            ->where('payment_method', '!=', PaymentMethod::CASH->value)
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->with('customer.user')
            ->chunkById(100, function ($orders) use ($cancelled) {
                foreach ($orders as $order) {
                    if ($this->option('dry-run')) {
                        $cancelled->push($order);

                        continue;
                    }

                    if (! OrderCanceller::cancelAndRestock($order)) {
                        continue;
                    }
                    $cancelled->push($order);

                    if ($user = $order->customer?->user) {
                        AppNotification::create([
                            'title' => __('Order cancelled'),
                            'content' => __('Order :code was cancelled because the payment was not completed. You can order again any time.', ['code' => '#'.($order->prefix ?? '').$order->order_code]),
                            'type' => 'order',
                            'user_id' => $user->id,
                        ]);
                    }
                }
            });

        $codes = $cancelled->map(fn ($o) => '#'.($o->prefix ?? '').$o->order_code)->implode(', ');

        if ($this->option('dry-run')) {
            $this->info("Would cancel {$cancelled->count()}: {$codes}");

            return self::SUCCESS;
        }

        if ($cancelled->isNotEmpty()) {
            AdminNotifier::notify(
                'admin_unpaid_cancelled', 0, now()->format('Y-m-d H:i'),
                trans_choice(':count unpaid order cancelled|:count unpaid orders cancelled', $cancelled->count(), ['count' => $cancelled->count()]),
                __('Unpaid for over :minutes minutes, stock put back: :codes', ['minutes' => $minutes, 'codes' => $codes]),
                route('admin.order.index'),
            );
        }

        $this->info("Cancelled: {$cancelled->count()}");

        return self::SUCCESS;
    }
}
