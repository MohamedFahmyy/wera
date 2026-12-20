<?php

namespace App\Console\Commands;

use App\Models\Driver;
use App\Services\RiderCashMonitor;
use Illuminate\Console\Command;

class SendRiderCashRemindersCommand extends Command
{
    protected $signature = 'rider:cash-reminders';

    protected $description = 'Morning reminder to riders holding more cash than the limit; tells the admin about long overruns';

    public function handle(): int
    {
        $checked = 0;

        Driver::query()->whereHas('user')->where('total_cash_collected', '>', 0)->with('user')
            ->chunkById(200, function ($drivers) use (&$checked) {
                foreach ($drivers as $driver) {
                    RiderCashMonitor::check($driver, daily: true);
                    $checked++;
                }
            });

        $this->info("Riders checked: {$checked}");

        return self::SUCCESS;
    }
}
