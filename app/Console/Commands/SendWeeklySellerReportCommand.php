<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ReturnOrder;
use App\Models\Shop;
use App\Services\SellerNotifier;
use App\Services\StockInsights;
use App\Support\WhatsAppTemplates;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Saturday summary for every shop: sales this week vs last week, orders, returns,
 * best sellers and the stock situation, so the seller knows how the shop is doing
 * without opening the panel.
 */
class SendWeeklySellerReportCommand extends Command
{
    protected $signature = 'seller:weekly-report {--shop= : Only this shop id (for testing)}';

    protected $description = 'Send each seller a weekly summary of sales, orders, returns and stock';

    public function handle(): int
    {
        $end = now();
        $start = $end->copy()->subDays(7);
        $prevStart = $start->copy()->subDays(7);
        $sent = 0;

        Shop::query()
            ->whereHas('user')
            ->when($this->option('shop'), fn ($q, $id) => $q->whereKey($id))
            ->chunkById(100, function ($shops) use ($start, $end, $prevStart, &$sent) {
                foreach ($shops as $shop) {
                    $report = $this->report($shop, $start, $end, $prevStart);

                    // A shop with nothing to say (no orders either week, nothing in stock) gets no message.
                    if ($report['orders'] === 0 && $report['prev_sales'] == 0 && $report['low_stock'] === 0 && $report['slow'] === 0) {
                        continue;
                    }

                    $sent += (int) $this->send($shop, $report);
                }
            });

        $this->info("Weekly reports queued: {$sent}");

        return self::SUCCESS;
    }

    /** @return array<string, mixed> */
    public function report(Shop $shop, Carbon $start, Carbon $end, Carbon $prevStart): array
    {
        $orders = fn (Carbon $from, Carbon $to) => Order::query()
            ->where('shop_id', $shop->id)
            ->where('order_status', '!=', OrderStatus::CANCELLED->value)
            ->whereBetween('created_at', [$from, $to]);

        $sales = (float) $orders($start, $end)->sum('payable_amount');
        $prevSales = (float) $orders($prevStart, $start)->sum('payable_amount');

        $best = DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->join('products', 'products.id', '=', 'order_products.product_id')
            ->where('orders.shop_id', $shop->id)
            ->where('orders.order_status', '!=', OrderStatus::CANCELLED->value)
            ->whereBetween('orders.created_at', [$start, $end])
            ->groupBy('products.id', 'products.name')
            ->orderByRaw('sum(order_products.quantity) desc')
            ->limit(3)
            ->get(['products.name', DB::raw('sum(order_products.quantity) as qty')]);

        return [
            'sales' => $sales,
            'prev_sales' => $prevSales,
            // null when there was nothing last week to compare with.
            'change' => $prevSales > 0 ? (int) round(($sales - $prevSales) / $prevSales * 100) : null,
            'orders' => $orders($start, $end)->count(),
            'returns' => ReturnOrder::where('shop_id', $shop->id)->whereBetween('created_at', [$start, $end])->count(),
            'best' => $best->map(fn ($p) => $p->name.' ('.(int) $p->qty.')')->all(),
            'low_stock' => StockInsights::lowStock($shop)->count(),
            'slow' => StockInsights::slowMovingQuery($shop)->count(),
        ];
    }

    private function send(Shop $shop, array $r): bool
    {
        $salesText = showCurrency(round($r['sales'], 2));
        if ($r['change'] !== null) {
            $salesText .= ' ('.($r['change'] >= 0 ? '+' : '').$r['change'].'% '.__('vs last week').')';
        }

        $best = $r['best'] ? implode(', ', $r['best']) : __('no sales');

        $body = implode("\n", array_filter([
            __('Weekly report for :shop', ['shop' => $shop->name]),
            __('Sales: :sales', ['sales' => $salesText]),
            __('Orders: :count', ['count' => $r['orders']]),
            __('Returns: :count', ['count' => $r['returns']]),
            __('Best sellers: :list', ['list' => $best]),
            $r['low_stock'] ? __(':count product(s) running low', ['count' => $r['low_stock']]) : null,
            $r['slow'] ? __(':count product(s) not selling', ['count' => $r['slow']]) : null,
        ]));

        return SellerNotifier::dispatch(
            $shop,
            WhatsAppTemplates::SELLER_WEEKLY_REPORT,
            $shop->id,
            __('Weekly report'),
            $body,
            route('shop.dashboard.index'),
            [(string) $shop->name, $salesText, (string) $r['orders'], (string) $r['returns'], $best],
            // One report per shop per ISO week.
            cycle: now()->format('o-\WW'),
        );
    }
}
