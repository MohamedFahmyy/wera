<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\DriverCashSubmission;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Models\Withdraw;
use App\Services\AdminNotifier;
use App\Services\StuckOrders;
use App\Support\Automations;
use App\Support\WhatsAppTemplates;
use Illuminate\Console\Command;

/** Every morning: yesterday at a glance, and what is waiting for the admin. */
class SendAdminDailySummaryCommand extends Command
{
    protected $signature = 'admin:daily-summary {--date= : Day to summarise (Y-m-d), default yesterday}';

    protected $description = "Send the admin a summary of yesterday's sales, orders and what needs attention";

    public function handle(): int
    {
        if (! Automations::enabled(WhatsAppTemplates::ADMIN_DAILY_SUMMARY)) {
            $this->info('Morning summary is switched off.');

            return self::SUCCESS;
        }

        $day = $this->option('date') ? now()->parse($this->option('date')) : now()->subDay();
        [$from, $to] = [$day->copy()->startOfDay(), $day->copy()->endOfDay()];

        $placed = Order::query()->whereBetween('created_at', [$from, $to]);
        $orders = (clone $placed)->count();
        $cancelled = (clone $placed)->where('order_status', OrderStatus::CANCELLED->value)->count();
        $sales = (float) (clone $placed)->where('order_status', '!=', OrderStatus::CANCELLED->value)->sum('payable_amount');
        $delivered = Order::query()->whereBetween('delivered_at', [$from, $to])->count();
        $risky = (clone $placed)->where('risk_level', 'high')->count();

        $newShops = Shop::query()->whereBetween('created_at', [$from, $to])->count();
        $shopsWaiting = Shop::query()->where('status', false)->count();
        $newCustomers = User::role('customer')->whereBetween('created_at', [$from, $to])->count();

        $attention = array_filter([
            ($n = StuckOrders::query()->count()) ? trans_choice(':count stuck order|:count stuck orders', $n, ['count' => $n]) : null,
            $risky ? trans_choice(':count suspicious order|:count suspicious orders', $risky, ['count' => $risky]) : null,
            ($n = Product::query()->withoutGlobalScopes()->where('is_approve', false)->whereNull('deleted_at')->count()) ? trans_choice(':count product to approve|:count products to approve', $n, ['count' => $n]) : null,
            $shopsWaiting ? trans_choice(':count shop to approve|:count shops to approve', $shopsWaiting, ['count' => $shopsWaiting]) : null,
            ($n = Withdraw::where('status', 'pending')->count()) ? trans_choice(':count withdraw request|:count withdraw requests', $n, ['count' => $n]) : null,
            ($n = DriverCashSubmission::where('status', 'pending')->count()) ? trans_choice(':count rider deposit to check|:count rider deposits to check', $n, ['count' => $n]) : null,
        ]);

        $date = $day->format('d M Y');
        $salesLine = __('Sales :sales from :orders orders (:delivered delivered, :cancelled cancelled)', [
            'sales' => showCurrency(round($sales, 2)), 'orders' => $orders, 'delivered' => $delivered, 'cancelled' => $cancelled,
        ]);
        $newLine = __(':shops new sellers, :customers new customers', ['shops' => $newShops, 'customers' => $newCustomers]);
        $attentionLine = $attention ? implode(', ', $attention) : __('nothing waiting');

        $text = implode("\n", [
            '*'.__('Summary for :date', ['date' => $date]).'*',
            $salesLine,
            $newLine,
            __('Needs attention: :list', ['list' => $attentionLine]),
            __('Open the panel: :url', ['url' => route('admin.dashboard.index')]),
        ]);

        $sent = AdminNotifier::notify(
            WhatsAppTemplates::ADMIN_DAILY_SUMMARY, 0, $day->toDateString(),
            __('Summary for :date', ['date' => $date]),
            $salesLine.'. '.$newLine.'. '.__('Needs attention: :list', ['list' => $attentionLine]),
            route('admin.dashboard.index'),
            'info',
            ['kind' => WhatsAppTemplates::ADMIN_DAILY_SUMMARY, 'variables' => [$date, $salesLine, $newLine, $attentionLine], 'text' => $text],
        );

        $this->line($text);
        $this->info($sent ? 'Summary sent.' : 'Already sent for this day.');

        return self::SUCCESS;
    }
}
