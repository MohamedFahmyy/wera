<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('low-stock-alert')
    ->dailyAt('08:00')
    // ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('customer:cart-reminders')->hourly()->withoutOverlapping()->runInBackground();
Schedule::command('customer:review-requests')->everyThreeHours()->withoutOverlapping()->runInBackground();

// Seller automations
Schedule::command('seller:sale-status')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
Schedule::command('seller:subscription-reminders')->dailyAt('09:00')->withoutOverlapping()->runInBackground();
Schedule::command('seller:weekly-report')->weeklyOn(6, '09:00')->withoutOverlapping()->runInBackground();

// Rider automations
Schedule::command('rider:cash-reminders')->dailyAt('09:00')->withoutOverlapping()->runInBackground();
Schedule::command('rider:expire-offers')->everyMinute()->withoutOverlapping()->runInBackground();

// Admin automations
Schedule::command('admin:daily-summary')->dailyAt('08:00')->withoutOverlapping()->runInBackground();
Schedule::command('admin:stuck-orders')->hourly()->withoutOverlapping()->runInBackground();
Schedule::command('admin:cancel-unpaid')->everyTenMinutes()->withoutOverlapping()->runInBackground();
Schedule::command('admin:seller-health')->weeklyOn(1, '09:00')->withoutOverlapping()->runInBackground();

// Background jobs (messages, alerts) on hosting without a process manager: the cron that runs
// the scheduler also drains the queue every minute. A Supervisor-run `queue:work` can replace it.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();
