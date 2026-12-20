<?php

namespace App\Services;

use App\Jobs\SendRiderNotificationJob;
use App\Models\CustomerNotificationLog;
use App\Models\Notification as AppNotification;
use App\Models\User;
use App\Support\Automations;
use Illuminate\Support\Facades\Log;

/**
 * One entry point for rider automations (cash reminder, deposit and withdraw results).
 * Checks the admin switch, writes the shared dedupe log, then delivers on the queue to the
 * rider app (notification list by user), push and WhatsApp.
 */
class RiderNotifier
{
    /**
     * @param  array<int, string>  $whatsappVariables  positional values for the official template
     * @param  array<int, string>  $channels  any of in_app, push, whatsapp
     * @param  string  $appType  notification type the rider app shows (info, success, danger, ...)
     */
    public static function dispatch(
        ?User $rider,
        string $type,
        int $refId,
        string $title,
        string $body,
        ?string $url = null,
        array $whatsappVariables = [],
        string $cycle = '',
        array $channels = ['in_app', 'push', 'whatsapp'],
        string $appType = 'info',
    ): bool {
        if (! $rider || ! Automations::enabled($type)) {
            return false;
        }

        $log = CustomerNotifier::claim($rider->id, $type, $refId, $cycle);
        if (! $log) {
            return false;
        }

        SendRiderNotificationJob::dispatch($log->id, $title, $body, $url, $whatsappVariables, $channels, $appType);

        return true;
    }

    public static function deliver(CustomerNotificationLog $log, string $title, string $body, ?string $url, array $whatsappVariables, array $channels, string $appType): void
    {
        $rider = $log->user;
        if (! $rider) {
            return;
        }

        $sent = [];

        if (in_array('in_app', $channels, true)) {
            try {
                AppNotification::create([
                    'title' => $title,
                    'content' => $body,
                    'url' => $url,
                    'type' => $appType,
                    'user_id' => $rider->id,
                ]);
                $sent[] = 'in_app';
            } catch (\Throwable $e) {
                Log::warning('Rider in-app notification failed: '.$e->getMessage(), ['type' => $log->type]);
            }
        }

        if (in_array('push', $channels, true)) {
            try {
                $tokens = $rider->devices()->pluck('key')->all();
                if ($tokens && (NotificationServices::sendNotification($body, $tokens, $title)['success'] ?? false)) {
                    $sent[] = 'push';
                }
            } catch (\Throwable $e) {
                Log::warning('Rider push failed: '.$e->getMessage(), ['type' => $log->type]);
            }
        }

        if (in_array('whatsapp', $channels, true)
            && WhatsAppNotifier::customerMessage($rider, $log->type, $whatsappVariables, $body, 'n'.$log->id)) {
            $sent[] = 'whatsapp';
        }

        $log->update(['channels' => $sent, 'status' => 'sent', 'sent_at' => now()]);
    }
}
