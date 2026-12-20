<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Notification as AppNotification;
use App\Support\Automations;
use App\Support\WhatsAppTemplates;

/**
 * Keeps riders from sitting on too much cash. The cash counted is what the rider still
 * holds and has not sent for approval yet (Driver::claimableCashAmount).
 *  - nearing the limit (warn %): one reminder that day;
 *  - over the limit: a reminder that day (and every morning from the daily command);
 *  - over the limit for N days: the admin is told once for that stretch.
 */
class RiderCashMonitor
{
    /** @param  bool  $daily  true from the morning command: repeat the "over the limit" reminder */
    public static function check(Driver $driver, bool $daily = false): void
    {
        $limit = Automations::value('rider_cash_limit');
        $rider = $driver->user;
        if ($limit <= 0 || ! $rider) {
            return;
        }

        $cash = $driver->claimableCashAmount();
        $today = now()->toDateString();

        if ($cash < $limit) {
            if ($driver->cash_over_limit_since) {
                $driver->forceFill(['cash_over_limit_since' => null])->saveQuietly();
            }

            // Early reminder only when cash just came in, not every morning.
            if (! $daily && $cash >= $limit * Automations::value('rider_cash_warn_percent') / 100) {
                self::remind($driver, $cash, $limit, "warn:{$today}",
                    __('Hi :name, you are holding :cash in cash (limit :limit). Please deposit it soon.', self::words($rider, $cash, $limit)));
            }

            return;
        }

        if (! $driver->cash_over_limit_since) {
            $driver->forceFill(['cash_over_limit_since' => now()])->saveQuietly();
        }

        self::remind($driver, $cash, $limit, "over:{$today}",
            __('Hi :name, you are holding :cash in cash, over the :limit limit. Please deposit it today.', self::words($rider, $cash, $limit)),
            'danger');

        self::alertAdminIfOverTooLong($driver, $cash, $limit);
    }

    private static function remind(Driver $driver, float $cash, int $limit, string $cycle, string $body, string $appType = 'info'): void
    {
        $rider = $driver->user;

        RiderNotifier::dispatch(
            $rider,
            WhatsAppTemplates::RIDER_CASH_REMINDER,
            $driver->id,
            __('Deposit your cash'),
            $body,
            null,
            [self::firstName($rider), showCurrency(round($cash, 2)), showCurrency($limit)],
            cycle: $cycle,
            appType: $appType,
        );
    }

    private static function alertAdminIfOverTooLong(Driver $driver, float $cash, int $limit): void
    {
        $since = $driver->cash_over_limit_since;
        $days = Automations::value('rider_cash_admin_after_days');
        if (! $since || $since->gt(now()->subDays($days)) || ! Automations::enabled(WhatsAppTemplates::RIDER_CASH_REMINDER)) {
            return;
        }

        // Once per stretch over the limit (the stretch is named by the day it began).
        $log = CustomerNotifier::claim($driver->user_id, 'rider_cash_admin_alert', $driver->id, $since->toDateString());
        if (! $log) {
            return;
        }

        $rider = $driver->user;

        // Admin notifications have no user and no shop (see Admin\NotificationController).
        AppNotification::create([
            'title' => __('Rider over cash limit'),
            'content' => __(':name has held :cash in cash (limit :limit) for :days days.', [
                'name' => $rider->name, 'cash' => showCurrency(round($cash, 2)), 'limit' => showCurrency($limit), 'days' => max($days, (int) floor($since->diffInDays(now()))),
            ]),
            'url' => route('admin.rider.show', $rider->id),
            'icon' => 'bi-cash-coin',
            'type' => 'danger',
        ]);

        $log->update(['channels' => ['admin_in_app'], 'status' => 'sent', 'sent_at' => now()]);
    }

    private static function words($rider, float $cash, int $limit): array
    {
        return ['name' => self::firstName($rider), 'cash' => showCurrency(round($cash, 2)), 'limit' => showCurrency($limit)];
    }

    private static function firstName($rider): string
    {
        $name = trim((string) $rider->name);

        return $name !== '' ? $name : __('Rider');
    }
}
