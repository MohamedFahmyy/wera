<?php

namespace App\Console\Commands;

use App\Events\LowStockAlertEvent;
use App\Models\GeneraleSetting;
use App\Models\Product;
use App\Models\Shop;
use App\Services\SellerNotifier;
use App\Services\StockInsights;
use App\Support\WhatsAppTemplates;
use Illuminate\Console\Command;

class LowStockCommand extends Command
{
    private const MAIL_THROTTLE_MICROSECONDS = 1000000;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'low-stock-alert';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send low stock alerts';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $setting = GeneraleSetting::first();

        if ($setting?->low_stock_alert) {
            $products = Product::query()->isActive()->where('quantity', '<=', $setting?->low_stock_alert_quantity)->get();
            $grouped = $products->groupBy('shop_id')->filter(fn ($shopProducts, $shopId) => ! empty($shopId));
            $mailEnabled = (bool) $setting?->low_stock_mail_notification;

            foreach ($grouped->values() as $index => $shopProducts) {
                $productData = $shopProducts->map(fn ($p) => [
                    'name' => $p->name,
                    'quantity' => $p->quantity,
                ])->toArray();

                event(new LowStockAlertEvent($productData, $shopProducts->first()->shop_id));

                if ($mailEnabled && $index < ($grouped->count() - 1)) {
                    usleep(self::MAIL_THROTTLE_MICROSECONDS);
                }
            }
        }

        $this->sendWhatsAppSummaries(isset($grouped) ? $grouped->keys()->map(fn ($id) => (int) $id)->all() : []);
    }

    /**
     * One message per shop with what is running out and how many days are left at the
     * current pace (StockInsights). Shops already alerted above only get WhatsApp; shops
     * flagged only by the days-left rule also get the panel notification and push.
     */
    private function sendWhatsAppSummaries(array $alreadyAlertedShopIds): void
    {
        Shop::query()->whereHas('user')->whereHas('products')->chunkById(100, function ($shops) use ($alreadyAlertedShopIds) {
            foreach ($shops as $shop) {
                $items = StockInsights::lowStock($shop);
                if ($items->isEmpty()) {
                    continue;
                }

                $summary = StockInsights::summary($items);

                SellerNotifier::dispatch(
                    $shop,
                    WhatsAppTemplates::SELLER_LOW_STOCK,
                    $shop->id,
                    __('Low stock'),
                    __(':shop: :count product(s) running low. :list', ['shop' => $shop->name, 'count' => $items->count(), 'list' => $summary]),
                    route('shop.product.index'),
                    [(string) $shop->name, (string) $items->count(), $summary],
                    cycle: now()->toDateString(),
                    channels: in_array($shop->id, $alreadyAlertedShopIds, true) ? ['whatsapp'] : ['in_app', 'push', 'whatsapp'],
                );
            }
        });
    }
}
