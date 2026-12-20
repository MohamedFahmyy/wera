<?php

namespace App\Console\Commands;

use App\Services\RiderAutoAssigner;
use Illuminate\Console\Command;

class ExpireRiderOffersCommand extends Command
{
    protected $signature = 'rider:expire-offers';

    protected $description = 'Move auto-assigned orders nobody accepted in time to the next nearest rider';

    public function handle(): int
    {
        $this->info('Offers moved on: '.RiderAutoAssigner::expireOverdue());

        return self::SUCCESS;
    }
}
