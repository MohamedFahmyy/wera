<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\RiderAutoAssigner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class AutoAssignRiderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        if ($order = Order::find($this->orderId)) {
            RiderAutoAssigner::start($order);
        }
    }
}
