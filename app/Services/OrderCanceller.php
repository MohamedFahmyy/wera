<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Cancels an order and puts its stock back, the same way a customer or shop cancel does
 * (product quantity back, flash-sale "sold" count back down).
 */
class OrderCanceller
{
    public static function cancelAndRestock(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            // Re-read under a lock so two runs (or a late payment) cannot both act on it.
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $order || in_array($order->getAttributes()['order_status'] ?? null, [OrderStatus::CANCELLED->value, OrderStatus::DELIVERED->value], true)) {
                return false;
            }

            $order->update(['order_status' => OrderStatus::CANCELLED->value]);

            foreach ($order->products as $product) {
                $qty = (int) $product->pivot->quantity;
                $product->update(['quantity' => $product->quantity + $qty]);

                $flashSale = $product->flashSales?->first();
                if ($flashSale && $product->pivot?->price) {
                    $flashSaleProduct = $flashSale->products()->where('id', $product->id)->first();
                    if ($flashSaleProduct && $flashSaleProduct->pivot->sale_quantity >= $qty && $product->pivot->price == $flashSaleProduct->pivot->price) {
                        $flashSale->products()->updateExistingPivot($product->id, [
                            'sale_quantity' => $flashSaleProduct->pivot->sale_quantity - $qty,
                        ]);
                    }
                }
            }

            return true;
        });
    }

    /**
     * A payment came in for orders that were already cancelled (e.g. auto-cancelled while the
     * customer was still paying): the money is taken but the order is off, so tell the admin
     * to refund or restore it. Call right after marking a payment's orders paid.
     */
    public static function warnIfPaidAfterCancel($payment): void
    {
        try {
            $orders = $payment?->orders()->where('order_status', OrderStatus::CANCELLED->value)->get() ?? collect();

            foreach ($orders as $order) {
                AdminNotifier::notify(
                    'admin_paid_after_cancel', $order->id, 'paid',
                    __('Paid after cancel: order :code', ['code' => '#'.($order->prefix ?? '').$order->order_code]),
                    __('The customer paid :amount for an order that was already cancelled. Refund the customer or restore the order.', [
                        'amount' => showCurrency($order->payable_amount),
                    ]),
                    route('admin.order.show', $order->id),
                    'danger',
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Paid-after-cancel check failed: '.$e->getMessage());
        }
    }
}
