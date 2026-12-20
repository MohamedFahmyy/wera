<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\ShopSubscription;
use App\Services\SellerNotifier;
use App\Support\WhatsAppTemplates;
use Illuminate\Console\Command;

/**
 * Warns a seller before the shop subscription stops: 7, 3 and 1 day(s) before it ends,
 * and when the plan's remaining sales run low (a shop with no sales left cannot sell).
 */
class SendSubscriptionRemindersCommand extends Command
{
    protected $signature = 'seller:subscription-reminders';

    protected $description = 'Remind sellers before their subscription ends or its sales run out';

    private const DAYS_BEFORE = [7, 3, 1];

    public function handle(): int
    {
        $sent = 0;

        ShopSubscription::query()
            ->where('status', SubscriptionStatus::ACTIVE->value)
            ->with('shop')
            ->chunkById(200, function ($subscriptions) use (&$sent) {
                foreach ($subscriptions as $subscription) {
                    $shop = $subscription->shop;
                    if (! $shop) {
                        continue;
                    }

                    $endsAt = $subscription->ends_at;
                    $endDate = $endsAt ? $endsAt->toFormattedDateString() : '-';

                    // Time running out.
                    if ($endsAt && $endsAt->isFuture()) {
                        $daysLeft = (int) ceil(now()->diffInMinutes($endsAt) / 1440);
                        $step = collect(self::DAYS_BEFORE)->first(fn ($d) => $daysLeft <= $d && $daysLeft > $this->nextStep($d));

                        if ($step !== null) {
                            $what = trans_choice(':count day left|:count days left', $daysLeft, ['count' => $daysLeft]);
                            $sent += (int) $this->remind($subscription, $what, $endDate, "days:{$step}");
                        }
                    }

                    // Sales running out (plans with a sale limit).
                    $remaining = $subscription->remaining_sales;
                    if ($subscription->sale_limit && $remaining !== null) {
                        $lowAt = max(5, (int) ceil($subscription->sale_limit * 0.1));

                        if ($remaining <= 0) {
                            $sent += (int) $this->remind($subscription, __('no sales left'), $endDate, 'sales:0');
                        } elseif ($remaining <= $lowAt) {
                            $what = trans_choice(':count sale left|:count sales left', $remaining, ['count' => $remaining]);
                            $sent += (int) $this->remind($subscription, $what, $endDate, 'sales:low');
                        }
                    }
                }
            });

        $this->info("Subscription reminders queued: {$sent}");

        return self::SUCCESS;
    }

    /** The reminder step after $d (7 -> 3 -> 1 -> 0), so each step fires once. */
    private function nextStep(int $d): int
    {
        $steps = self::DAYS_BEFORE;
        $i = array_search($d, $steps, true);

        return $steps[$i + 1] ?? 0;
    }

    private function remind(ShopSubscription $subscription, string $what, string $endDate, string $cycle): bool
    {
        $shop = $subscription->shop;

        return SellerNotifier::dispatch(
            $shop,
            WhatsAppTemplates::SELLER_SUBSCRIPTION_REMINDER,
            $subscription->id,
            __('Subscription reminder'),
            __(':shop: your subscription has :what (ends :date). Renew to keep selling.', [
                'shop' => $shop->name, 'what' => $what, 'date' => $endDate,
            ]),
            route('shop.subscription.index'),
            [(string) $shop->name, $what, $endDate],
            cycle: $cycle,
        );
    }
}
