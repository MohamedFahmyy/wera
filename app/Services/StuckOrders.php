<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Automations;
use Illuminate\Database\Eloquent\Builder;

/** Orders sitting in one status (before delivery) longer than the admin's limit. */
class StuckOrders
{
    public static function query(): Builder
    {
        $before = now()->subHours(Automations::value('admin_stuck_hours'));

        return Order::query()
            ->whereNotIn('order_status', [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value])
            // Orders from before this feature have no status time yet: their last update stands in.
            ->whereRaw('coalesce(status_changed_at, updated_at) <= ?', [$before]);
    }
}
