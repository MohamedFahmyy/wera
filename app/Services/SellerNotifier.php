<?php

namespace App\Services;

use App\Jobs\SendSellerNotificationJob;
use App\Models\CustomerNotificationLog;
use App\Models\Notification as AppNotification;
use App\Models\Shop;
use Illuminate\Support\Facades\Log;

/**
 * One entry point for seller automations (low stock, sale started/ended, subscription
 * reminder, weekly report). Checks the admin switch and the seller's own switch, writes
 * the same dedupe log customers use, then delivers on the queue to the seller panel
 * (shop notification), push and WhatsApp.
 */
class SellerNotifier
{
    /**
     * @param  array<int, string>  $whatsappVariables  positional values for the official template
     * @param  array<int, string>  $channels  any of in_app, push, whatsapp
     */
    public static function dispatch(
        ?Shop $shop,
        string $type,
        int $refId,
        string $title,
        string $body,
        ?string $url = null,
        array $whatsappVariables = [],
        string $cycle = '',
        array $channels = ['in_app', 'push', 'whatsapp'],
    ): bool {
        if (! $shop || ! $shop->user_id || ! \App\Support\Automations::enabled($type) || ! $shop->wantsAutomation($type)) {
            return false;
        }

        $log = CustomerNotifier::claim($shop->user_id, $type, $refId, $cycle);
        if (! $log) {
            return false;
        }

        SendSellerNotificationJob::dispatch($log->id, $shop->id, $title, $body, $url, $whatsappVariables, $channels);

        return true;
    }

    public static function deliver(CustomerNotificationLog $log, Shop $shop, string $title, string $body, ?string $url, array $whatsappVariables, array $channels): void
    {
        $user = $shop->user;
        $sent = [];

        if (in_array('in_app', $channels, true)) {
            try {
                // The seller panel lists notifications by shop.
                AppNotification::create([
                    'title' => $title,
                    'content' => $body,
                    'url' => $url,
                    'type' => $log->type,
                    'shop_id' => $shop->id,
                ]);
                $sent[] = 'in_app';
            } catch (\Throwable $e) {
                Log::warning('Seller in-app notification failed: '.$e->getMessage(), ['type' => $log->type]);
            }
        }

        if ($user && in_array('push', $channels, true)) {
            try {
                $tokens = $user->devices()->pluck('key')->all();
                if ($tokens && (NotificationServices::sendNotification($body, $tokens, $title)['success'] ?? false)) {
                    $sent[] = 'push';
                }
            } catch (\Throwable $e) {
                Log::warning('Seller push failed: '.$e->getMessage(), ['type' => $log->type]);
            }
        }

        if ($user && in_array('whatsapp', $channels, true)
            && WhatsAppNotifier::customerMessage($user, $log->type, $whatsappVariables, $body, 'n'.$log->id)) {
            $sent[] = 'whatsapp';
        }

        $log->update(['channels' => $sent, 'status' => 'sent', 'sent_at' => now()]);
    }
}
