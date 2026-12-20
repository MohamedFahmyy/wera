<?php

namespace App\Jobs;

use App\Models\Driver;
use App\Services\RiderCashMonitor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class CheckRiderCashJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(public int $driverId) {}

    public function handle(): void
    {
        if ($driver = Driver::find($this->driverId)) {
            RiderCashMonitor::check($driver);
        }
    }
}
