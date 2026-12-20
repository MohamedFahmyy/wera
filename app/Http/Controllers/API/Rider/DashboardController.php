<?php

namespace App\Http\Controllers\API\Rider;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Repositories\DriverRepository;
use App\Support\Automations;

/**
 * The rider app's dashboard: the same figures the admin sees on
 * Admin -> Riders -> {rider}, for the rider who is signed in.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $driver = auth()->user()->driver;
        $user = $driver->user;

        $toDoOrders = $driver->driverOrders()->where('is_completed', false)->count();
        $deliveredOrders = $driver->driverOrders()->where('is_completed', true)->count();

        // Pre-orders are counted alongside orders, as the app's order list does.
        if (module_exists('PreOrder') && method_exists($driver, 'driverPreOrders')) {
            $toDoOrders += $driver->driverPreOrders()->where('is_completed', false)->count();
            $deliveredOrders += $driver->driverPreOrders()->where('is_completed', true)->count();
        }

        $totalCashCollected = $driver->orders()
            ->where('order_status', OrderStatus::DELIVERED->value)
            ->where('payment_method', PaymentMethod::CASH->value)
            ->sum('payable_amount');

        $wallet = DriverRepository::getWallet($driver);
        $location = $driver->driverLocation;

        $withdraws = $user->withdraws()
            ->selectRaw('status, SUM(amount) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return $this->json('rider dashboard', [
            'to_do_orders' => $toDoOrders,
            'delivered_orders' => $deliveredOrders,
            'current_cash_collected' => (float) ($driver->total_cash_collected ?? 0),
            'total_cash_collected' => (float) $totalCashCollected,
            'wallet_balance' => (float) ($wallet->balance ?? 0),
            'withdraw' => [
                'approved' => (float) ($withdraws['approved'] ?? 0),
                'pending' => (float) ($withdraws['pending'] ?? 0),
                'denied' => (float) ($withdraws['denied'] ?? 0),
            ],
            // Cash the rider still holds (deposits waiting for approval left out) against the
            // admin's limit; a limit of 0 means cash reminders are off. Over the limit, the
            // rider gets no auto-assigned offers.
            'cash' => [
                'in_hand' => $driver->claimableCashAmount(),
                'limit' => (int) Automations::value('rider_cash_limit'),
                'warn_percent' => (int) Automations::value('rider_cash_warn_percent'),
                'over_limit_since' => $driver->cash_over_limit_since?->toIso8601String(),
            ],
            // Whether auto-assign can reach this rider: online, with a recent location.
            'status' => [
                'online' => (bool) ($location?->status ?? true),
                'location_updated_at' => $location?->latitude !== null ? $location?->updated_at?->toIso8601String() : null,
                'location_fresh' => $location?->latitude !== null && $location->updated_at
                    && $location->updated_at->gte(now()->subMinutes(Automations::value('rider_location_fresh_minutes'))),
            ],
        ]);
    }
}
