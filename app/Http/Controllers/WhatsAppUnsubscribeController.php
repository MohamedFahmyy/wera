<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * The "stop" link at the end of every offer/reminder on WhatsApp. WA-SendPilot is send-only,
 * so a "STOP" reply never reaches us; this link does the same job in one tap, without login.
 */
class WhatsAppUnsubscribeController extends Controller
{
    public function __invoke(Request $request, User $user, ?string $code = null)
    {
        $appName = generaleSetting('setting')?->name ?: config('app.name');

        // Short link (/wa/stop/{user}/{code}); older messages carry a signed URL instead.
        // Checked here rather than with the `signed` middleware: the app's 403 page needs a
        // signed-in admin layout and breaks for a customer coming from WhatsApp.
        $valid = $code !== null
            ? hash_equals(User::whatsAppStopCode($user->id), $code)
            : $request->hasValidSignature();

        if (! $valid) {
            return response()->view('whatsapp-unsubscribed', ['appName' => $appName, 'state' => 'invalid'], 403);
        }

        // Opening the link only asks. Link previews, scanners and browser prefetch also open
        // links, so consent is withdrawn only when the customer presses the button (POST).
        if (! $request->isMethod('post')) {
            return response()->view('whatsapp-unsubscribed', ['appName' => $appName, 'state' => 'confirm']);
        }

        $user->setWhatsAppMarketingConsent(false);

        return response()->view('whatsapp-unsubscribed', ['appName' => $appName, 'state' => 'done']);
    }
}
