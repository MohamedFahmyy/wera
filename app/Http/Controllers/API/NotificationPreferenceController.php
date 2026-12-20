<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's message choices:
 *  - automation_notifications: automated messages in the app and as push (on unless turned off);
 *  - whatsapp_marketing: offers and reminders on WhatsApp (off unless the customer agrees).
 */
class NotificationPreferenceController extends Controller
{
    public function show(): JsonResponse
    {
        return $this->json('notification preferences', $this->preferences());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'automation_notifications' => 'sometimes|boolean',
            'whatsapp_marketing' => 'sometimes|boolean',
        ]);

        $user = auth()->user();

        if (array_key_exists('automation_notifications', $data)) {
            $user->update(['automation_notifications' => (bool) $data['automation_notifications']]);
        }

        if (array_key_exists('whatsapp_marketing', $data)) {
            $user->setWhatsAppMarketingConsent((bool) $data['whatsapp_marketing']);
        }

        return $this->json('notification preferences updated', $this->preferences());
    }

    private function preferences(): array
    {
        $user = auth()->user()->fresh();

        return [
            'automation_notifications' => (bool) ($user->automation_notifications ?? true),
            'whatsapp_marketing' => $user->hasWhatsAppMarketingConsent(),
            'whatsapp_marketing_since' => $user->whatsapp_marketing_consent_at?->toIso8601String(),
        ];
    }
}
