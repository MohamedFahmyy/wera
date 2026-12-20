<?php

namespace App\Services;

use App\Enums\Roles;
use App\Models\Notification as AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Messages to the admin: the admin panel's notification list (no user, no shop) and,
 * for the morning summary, WhatsApp to the root account's phone.
 */
class AdminNotifier
{
    public static function root(): ?User
    {
        return User::role(Roles::ROOT->value)->first();
    }

    /**
     * Once per ($type, $refId, $cycle): returns false when it was already sent.
     *
     * @param  array{kind: string, variables: array<int, string>, text: string}|null  $whatsapp
     */
    public static function notify(string $type, int $refId, string $cycle, string $title, string $content, ?string $url = null, string $level = 'info', ?array $whatsapp = null): bool
    {
        $root = self::root();
        if (! $root) {
            return false;
        }

        $log = CustomerNotifier::claim($root->id, $type, $refId, $cycle);
        if (! $log) {
            return false;
        }

        $sent = [];

        try {
            AppNotification::create([
                'title' => $title,
                'content' => $content,
                'url' => $url,
                'icon' => $level === 'danger' ? 'bi-exclamation-triangle' : 'bi-bell',
                'type' => $level,
            ]);
            $sent[] = 'admin_in_app';
        } catch (\Throwable $e) {
            Log::warning('Admin notification failed: '.$e->getMessage(), ['type' => $type]);
        }

        if ($whatsapp && WhatsAppNotifier::customerMessage($root, $whatsapp['kind'], $whatsapp['variables'], $whatsapp['text'], 'n'.$log->id)) {
            $sent[] = 'whatsapp';
        }

        $log->update(['channels' => $sent, 'status' => 'sent', 'sent_at' => now()]);

        return true;
    }
}
