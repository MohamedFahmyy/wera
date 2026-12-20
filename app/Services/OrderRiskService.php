<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\ReturnOrder;
use App\Support\Automations;

/**
 * Rule-based checks on a new order, so the admin can look before shipping:
 *  - duplicate_order: the same customer ordered the same products in the last 24 hours;
 *  - many_open_cod: 3 or more cash orders from the customer are still not delivered;
 *  - often_cancels_or_returns: at least half of the customer's finished orders (2+) were cancelled or returned;
 *  - new_account_large_cod: an account under a day old places a big cash order.
 * Nothing is blocked; the order gets flags and a level, and the admin is told about high ones.
 */
class OrderRiskService
{
    public const LABELS = [
        'duplicate_order' => 'Same order placed again within 24 hours',
        'many_open_cod' => 'Customer has 3+ cash orders not yet delivered',
        'often_cancels_or_returns' => 'Customer often cancels or returns',
        'new_account_large_cod' => 'New account with a big cash order',
    ];

    /** @return array{flags: array<int, string>, level: ?string} */
    public static function assess(Order $order): array
    {
        $flags = [];
        $customerId = $order->customer_id;
        $isCod = ($order->getAttributes()['payment_method'] ?? null) === PaymentMethod::CASH->value;
        $others = Order::query()->where('customer_id', $customerId)->whereKeyNot($order->id);

        // Same products again within a day.
        $productIds = $order->products()->pluck('products.id')->sort()->values()->all();
        if ($productIds) {
            $recent = (clone $others)->where('created_at', '>=', $order->created_at->copy()->subDay())
                ->where('order_status', '!=', OrderStatus::CANCELLED->value)
                ->with('products:id')->get();
            foreach ($recent as $other) {
                if ($other->products->pluck('id')->sort()->values()->all() === $productIds) {
                    $flags[] = 'duplicate_order';
                    break;
                }
            }
        }

        if ($isCod) {
            $openCod = (clone $others)->where('payment_method', PaymentMethod::CASH->value)
                ->whereNotIn('order_status', [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value])->count();
            if ($openCod >= 3) {
                $flags[] = 'many_open_cod';
            }

            $user = $order->customer?->user;
            if ($user && $user->created_at && $user->created_at->gt(now()->subDay())
                && (float) $order->payable_amount >= Automations::value('admin_risk_large_cod') && Automations::value('admin_risk_large_cod') > 0) {
                $flags[] = 'new_account_large_cod';
            }
        }

        $finished = (clone $others)->whereIn('order_status', [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value])->count();
        $cancelled = (clone $others)->where('order_status', OrderStatus::CANCELLED->value)->count();
        $returned = ReturnOrder::where('customer_id', $customerId)->where('order_id', '!=', $order->id)->count();
        if ($finished >= 2 && ($cancelled + $returned) * 2 >= $finished) {
            $flags[] = 'often_cancels_or_returns';
        }

        $level = match (true) {
            ! $flags => null,
            in_array('duplicate_order', $flags, true) || count($flags) >= 2 => 'high',
            default => 'medium',
        };

        return ['flags' => $flags, 'level' => $level];
    }

    /** Checks the order, saves the result and tells the admin about high-risk orders. */
    public static function check(Order $order): void
    {
        $result = self::assess($order);
        if (! $result['level']) {
            return;
        }

        $order->forceFill(['risk_flags' => $result['flags'], 'risk_level' => $result['level']])->saveQuietly();

        if ($result['level'] === 'high') {
            $code = '#'.($order->prefix ?? '').$order->order_code;
            AdminNotifier::notify(
                'admin_order_risk', $order->id, 'high',
                __('Check order :code before shipping', ['code' => $code]),
                implode('; ', array_map(fn ($f) => __(self::LABELS[$f]), $result['flags'])),
                route('admin.order.show', $order->id),
                'danger',
            );
        }
    }
}
