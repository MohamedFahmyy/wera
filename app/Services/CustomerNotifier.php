<?php

namespace App\Services;

use App\Jobs\SendCustomerNotificationJob;
use App\Models\CustomerNotificationLog;
use App\Models\Notification as AppNotification;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * One entry point for customer automations (cart reminder, back in stock, price drop,
 * review request). It checks the customer's opt-out, writes a log row that stops the same
 * message going twice, then delivers over in-app, push and WhatsApp.
 *
 *   CustomerNotifier::dispatch($user, WhatsAppTemplates::PRICE_DROP, $product->id, $title, $body,
 *       url: '/product/x', whatsappVariables: [$name, $product->name, $price], cycle: (string) $price);
 */
class CustomerNotifier
{
    /** Queues the message. Returns false when it will not be sent (opted out or already sent). */
    public static function dispatch(
        ?User $user,
        string $type,
        int $refId,
        string $title,
        string $body,
        ?string $url = null,
        array $whatsappVariables = [],
        string $cycle = '',
        ?string $whatsappText = null,
    ): bool {
        // Null means the column was never loaded (fresh model): the DB default is opted in.
        if (! $user || ! ($user->automation_notifications ?? true) || ! \App\Support\Automations::enabled($type)) {
            return false;
        }

        $log = self::claim($user->id, $type, $refId, $cycle);
        if (! $log) {
            return false;
        }

        SendCustomerNotificationJob::dispatch($log->id, $title, $body, $url, $whatsappVariables, $whatsappText);

        return true;
    }

    /** Delivers a claimed message. Called by the job. */
    /**
     * $body is the short text for the app and push. WhatsApp gets $whatsappText when given
     * (it can carry a list and links), else the body followed by the link.
     */
    public static function deliver(CustomerNotificationLog $log, string $title, string $body, ?string $url, array $whatsappVariables, ?string $whatsappText = null): void
    {
        $user = $log->user;
        if (! $user) {
            return;
        }

        $channels = [];

        try {
            AppNotification::create([
                'title' => $title,
                'content' => $body,
                'url' => $url,
                'type' => $log->type,
                'user_id' => $user->id,
            ]);
            $channels[] = 'in_app';
        } catch (\Throwable $e) {
            Log::warning('Customer in-app notification failed: '.$e->getMessage(), ['type' => $log->type]);
        }

        try {
            $tokens = $user->devices()->pluck('key')->all();
            if ($tokens && (NotificationServices::sendNotification($body, $tokens, $title)['success'] ?? false)) {
                $channels[] = 'push';
            }
        } catch (\Throwable $e) {
            Log::warning('Customer push failed: '.$e->getMessage(), ['type' => $log->type]);
        }

        // WhatsApp checks its own switches (connected, kind enabled, phone present).
        // Offers and reminders go to WhatsApp only with the customer's consent; the customer
        // turns them off from the profile (Messages -> Offers and reminders on WhatsApp).
        $marketing = \App\Support\Automations::isMarketing($log->type);
        if (! $marketing || $user->hasWhatsAppMarketingConsent()) {
            $text = $whatsappText ?? ($url ? $body."\n".self::link($url) : $body);

            // A plain pointer to the opt-out (no link): people who know how to stop messages
            // turn them off instead of reporting the number as spam.
            if ($marketing) {
                $text .= "\n\n".__('You can turn off these messages from your profile.');
            }

            if (WhatsAppNotifier::customerMessage($user, $log->type, $whatsappVariables, $text, 'n'.$log->id)) {
                $channels[] = 'whatsapp';
            }
        }

        $log->update(['channels' => $channels, 'status' => 'sent', 'sent_at' => now()]);
    }

    /**
     * Full link for a storefront path ("/products/x/details" -> "https://shop.com/products/x/details").
     * Built from APP_URL, which must be the live site address for links in WhatsApp to open.
     */
    public static function link(string $path): string
    {
        // url('/?x=1') drops the slash ("shop.com?x=1"); join by hand to keep "shop.com/?x=1".
        return str_starts_with($path, 'http') ? $path : rtrim(url('/'), '/').'/'.ltrim($path, '/');
    }

    /** Storefront page of a product. */
    public static function productPath(\App\Models\Product $product): string
    {
        return '/products/'.$product->slug.'/details';
    }

    /** Inserts the dedupe row; null when this exact message was already claimed. Shared with SellerNotifier. */
    public static function claim(int $userId, string $type, int $refId, string $cycle): ?CustomerNotificationLog
    {
        try {
            return CustomerNotificationLog::create([
                'user_id' => $userId,
                'type' => $type,
                'ref_id' => $refId,
                'cycle' => $cycle,
                'status' => 'queued',
            ]);
        } catch (QueryException $e) {
            // Unique key hit (SQLSTATE 23000): already sent or queued. Anything else is a real failure.
            if ((string) $e->getCode() !== '23000') {
                Log::error('Customer notification log failed: '.$e->getMessage(), ['type' => $type]);
            }

            return null;
        }
    }
}
