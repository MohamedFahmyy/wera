<?php

namespace App\Services;

use App\Models\VerifyManage;
use Illuminate\Support\Facades\Cache;

/**
 * Delivers a phone OTP over the channel chosen in Admin → Manage Verification:
 * the SMS gateway (default) or WhatsApp.
 */
class PhoneOtpSender
{
    public const CHANNEL_SMS = 'sms';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public ?string $lastError = null;

    public static function channel(): string
    {
        $verifyManage = Cache::rememberForever('verify_manage', fn () => VerifyManage::first());

        return $verifyManage?->phone_otp_channel === self::CHANNEL_WHATSAPP
            ? self::CHANNEL_WHATSAPP
            : self::CHANNEL_SMS;
    }

    /**
     * @param  string  $kind  a WhatsAppTemplates key, so official mode knows which template to use
     * @param  string  $text  the message for SMS / unofficial WhatsApp
     */
    public function send(string $kind, ?string $phoneCode, ?string $phone, string $otp, string $text): bool
    {
        if (! $phone) {
            $this->lastError = 'No phone number.';

            return false;
        }

        if (self::channel() === self::CHANNEL_WHATSAPP) {
            $whatsapp = new WaSendPilotService;
            $sent = $whatsapp->sendOtp($kind, $phoneCode, $phone, $otp, $text);
            $this->lastError = $whatsapp->lastError;

            return $sent;
        }

        $sms = new SmsGatewayService;
        $sent = $sms->sendOtp($phoneCode, $phone, $text);
        $this->lastError = $sent ? null : 'SMS gateway could not send the message.';

        return $sent;
    }
}
