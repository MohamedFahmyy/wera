<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Services\CustomerNotifier;
use App\Support\WhatsAppTemplates;
use Illuminate\Console\Command;

class SendReviewRequestsCommand extends Command
{
    protected $signature = 'customer:review-requests {--min-days=1} {--max-days=2}';

    protected $description = 'Ask customers for a review 1-2 days after delivery';

    public function handle(): int
    {
        $from = now()->subDays((int) $this->option('max-days'));
        $to = now()->subDays((int) $this->option('min-days'));
        $sent = 0;

        Order::query()
            ->where('order_status', OrderStatus::DELIVERED->value)
            ->whereRaw('coalesce(delivered_at, updated_at) between ? and ?', [$from, $to])
            ->with(['customer.user', 'products'])
            ->chunkById(100, function ($orders) use (&$sent) {
                foreach ($orders as $order) {
                    $user = $order->customer?->user;
                    if (! $user) {
                        continue;
                    }

                    // First product of the order the customer has not reviewed yet.
                    $product = $order->products->first(fn ($p) => ! Review::withoutGlobalScopes()
                        ->where('customer_id', $order->customer_id)->where('product_id', $p->id)->exists());
                    if (! $product) {
                        continue;
                    }

                    $name = trim((string) $user->name) ?: __('Customer');

                    $ok = CustomerNotifier::dispatch(
                        $user,
                        WhatsAppTemplates::REVIEW_REQUEST,
                        (int) $order->id,
                        __('How was your order?'),
                        __('Hi :name, how did you like :product? Your review helps other shoppers.', [
                            'name' => $name, 'product' => $product->name,
                        ]),
                        // The product page has the review form.
                        CustomerNotifier::productPath($product),
                        [$name, (string) $product->name],
                    );

                    $sent += $ok ? 1 : 0;
                }
            });

        $this->info("Review requests queued: {$sent}");

        return self::SUCCESS;
    }
}
