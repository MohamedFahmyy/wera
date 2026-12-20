<?php

namespace App\Console\Commands;

use App\Models\Coupon;
use App\Models\FlashSale;
use App\Models\Shop;
use App\Services\SellerNotifier;
use App\Support\WhatsAppTemplates;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Flash sales and coupons already switch on and off by their dates (FlashSale::whereLive,
 * Coupon date scope). This tells the seller when that happens. Only changes in the last
 * day are reported, so the first run after deploy does not replay old sales.
 */
class SendSaleStatusAlertsCommand extends Command
{
    protected $signature = 'seller:sale-status';

    protected $description = 'Tell sellers when a flash sale with their products or one of their coupons starts or ends';

    public function handle(): int
    {
        $now = now();
        $since = $now->copy()->subDay();
        $sent = 0;

        // Flash sales are created by the admin; every shop with products in the sale is told.
        FlashSale::query()->where('status', 1)
            ->whereDate('start_date', '<=', $now->toDateString())
            ->whereDate('end_date', '>=', $since->toDateString())
            ->get()
            ->each(function (FlashSale $sale) use ($now, $since, &$sent) {
                $start = Carbon::parse($sale->start_date.' '.($sale->start_time ?: '00:00:00'));
                $end = Carbon::parse($sale->end_date.' '.($sale->end_time ?: '23:59:59'));

                $event = match (true) {
                    $end->between($since, $now) => 'ended',
                    $start->between($since, $now) && $end->gt($now) => 'started',
                    default => null,
                };
                if (! $event) {
                    return;
                }

                $shopIds = $sale->products()->distinct()->pluck('products.shop_id')->filter()->unique();
                foreach (Shop::whereIn('id', $shopIds)->get() as $shop) {
                    $sent += (int) $this->notify($shop, 'flash', $sale->id, __('Flash sale ":name"', ['name' => $sale->name]), $event,
                        route('shop.flashSale.index'));
                }
            });

        // Shop coupons.
        Coupon::query()->where('is_active', 1)
            ->where(fn ($q) => $q->whereBetween('started_at', [$since, $now])->orWhereBetween('expired_at', [$since, $now]))
            ->with('shop')
            ->get()
            ->each(function (Coupon $coupon) use ($now, $since, &$sent) {
                $ended = $coupon->expired_at && Carbon::parse($coupon->expired_at)->between($since, $now);
                $event = $ended ? 'ended' : 'started';

                $sent += (int) $this->notify($coupon->shop, 'coupon', $coupon->id, __('Coupon :code', ['code' => $coupon->code]), $event,
                    route('shop.voucher.index'));
            });

        $this->info("Sale status alerts queued: {$sent}");

        return self::SUCCESS;
    }

    private function notify(?Shop $shop, string $kind, int $id, string $what, string $event, string $url): bool
    {
        if (! $shop) {
            return false;
        }

        $eventText = $event === 'started' ? __('started') : __('ended');

        return SellerNotifier::dispatch(
            $shop,
            WhatsAppTemplates::SELLER_SALE_STATUS,
            $id,
            $event === 'started' ? __('Sale started') : __('Sale ended'),
            __(':shop: :what has :event.', ['shop' => $shop->name, 'what' => $what, 'event' => $eventText]),
            $url,
            [(string) $shop->name, $what, $eventText],
            // Flash sale 5 and coupon 5 are different things, and "started" and "ended" are two messages.
            cycle: "{$kind}:{$event}",
        );
    }
}
