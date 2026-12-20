<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\Order;
use App\Services\CustomerNotifier;
use App\Services\ProductAlertService;
use App\Support\WhatsAppTemplates;
use Illuminate\Console\Command;

class SendCartRemindersCommand extends Command
{
    protected $signature = 'customer:cart-reminders {--hours=24 : Hours a cart must sit untouched} {--max-age=72 : Ignore carts older than this many hours}';

    protected $description = 'Remind customers of items left in the cart';

    /** Straight to checkout with the whole cart selected (see Checkout.vue). */
    public const CART_PATH = '/checkout?cart=all';

    /**
     * The texts for one customer's cart: how many items, the total and the link. Short on
     * purpose: the cart itself shows the products.
     *
     * @return array{count: int, total: string, short: string, whatsapp: string}|null
     */
    private function message(int $customerId, string $name): ?array
    {
        $rows = Cart::query()->where('customer_id', $customerId)
            ->with(['product' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'price', 'discount_price')])
            ->get()
            ->filter(fn ($row) => $row->product);

        if ($rows->isEmpty()) {
            return null;
        }

        $count = $rows->count();
        $total = showCurrency(round($rows->sum(fn ($row) => ProductAlertService::effectivePrice(
            (float) $row->product->price,
            $row->product->discount_price !== null ? (float) $row->product->discount_price : null,
        ) * max(1, (int) $row->quantity)), 2));

        $short = trans_choice(
            'Hi :name, you left :count item in your cart (total :total).|Hi :name, you left :count items in your cart (total :total).',
            $count, ['name' => $name, 'count' => $count, 'total' => $total],
        );

        return [
            'count' => $count,
            'total' => $total,
            'short' => $short,
            'whatsapp' => $short."\n".__('Complete your order: :url', ['url' => CustomerNotifier::link(self::CART_PATH)]),
        ];
    }

    public function handle(): int
    {
        $from = now()->subHours((int) $this->option('max-age'));
        $to = now()->subHours((int) $this->option('hours'));
        $sent = 0;

        // One reminder per customer: the newest cart row decides if the cart is "abandoned".
        Cart::query()
            ->selectRaw('customer_id, max(updated_at) as last_touch, count(*) as items, max(id) as last_cart_id')
            ->groupBy('customer_id')
            ->havingRaw('max(updated_at) between ? and ?', [$from, $to])
            ->with('customer.user')
            ->orderBy('customer_id')
            ->chunk(200, function ($carts) use (&$sent) {
                foreach ($carts as $cart) {
                    $user = $cart->customer?->user;
                    if (! $user) {
                        continue;
                    }

                    // Bought something after leaving the cart: no nagging.
                    $ordered = Order::where('customer_id', $cart->customer_id)
                        ->where('created_at', '>', $cart->last_touch)
                        ->exists();
                    if ($ordered) {
                        continue;
                    }

                    $name = trim((string) $user->name) ?: __('Customer');
                    $message = $this->message($cart->customer_id, $name);
                    if (! $message) {
                        continue;
                    }

                    $ok = CustomerNotifier::dispatch(
                        $user,
                        WhatsAppTemplates::CART_REMINDER,
                        (int) $cart->customer_id,
                        __('You left items in your cart'),
                        $message['short'],
                        self::CART_PATH,
                        [$name, (string) $message['count'], $message['total'], CustomerNotifier::link(self::CART_PATH)],
                        // A cart touched again later is a new cycle.
                        cycle: (string) strtotime((string) $cart->last_touch),
                        whatsappText: $message['whatsapp'],
                    );

                    $sent += $ok ? 1 : 0;
                }
            });

        $this->info("Cart reminders queued: {$sent}");

        return self::SUCCESS;
    }
}
