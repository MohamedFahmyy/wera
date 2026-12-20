<?php

namespace App\Services;

use App\Models\SMSConfig;
use App\Services\Contracts\SmsGatewayInterface;
use App\Support\DefaultPhoneCode;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

class SmsGatewayService
{
    protected $gateway;

    public function __construct()
    {
        $smsConfig = SMSConfig::where('status', true)->first();

        if ($smsConfig) {
            $config = json_decode($smsConfig->data);
            $this->gateway = $this->resolveGateway($smsConfig->provider, $config);
        }
    }

    protected function resolveGateway(string $provider, $config): ?SmsGatewayInterface
    {
        switch ($provider) {
            case 'twilio':
                return App::makeWith(TwilioService::class, ['config' => $config]);
            case 'message_bird':
                return App::makeWith(MessageBirdService::class, ['config' => $config]);
            case 'nexmo':
                return App::makeWith(NexmoService::class, ['config' => $config]);
            case 'telesign':
                return App::makeWith(TelesignService::class, ['config' => $config]);
            default:
                return null;
        }
    }

    public function isConfigured(): bool
    {
        return $this->gateway !== null;
    }

    /**
     * Send an OTP text and report whether it went out. Failures are logged
     * instead of thrown so callers can answer the app with a clear message.
     */
    public function sendOtp(?string $phoneCode, ?string $phoneNumber, string $message): bool
    {
        if (! $this->gateway || ! $phoneNumber) {
            return false;
        }

        try {
            return $this->sendSMS($phoneCode ?: DefaultPhoneCode::get(), $phoneNumber, $message) !== false;
        } catch (\Throwable $e) {
            Log::warning('OTP SMS could not be sent', ['phone' => $phoneNumber, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Number handed to the gateway: the code is prefixed only when the number
     * does not already carry one ("+233..." or "233...").
     */
    public static function destination(?string $phoneCode, string $phoneNumber): string
    {
        $phone = trim($phoneNumber);
        $code = DefaultPhoneCode::digits($phoneCode);

        if ($code === null || str_starts_with($phone, '+') || str_starts_with($phone, '00')) {
            return $phone;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, $code) && strlen($digits) > strlen($code) + 6) {
            return $digits;
        }

        return $code.$digits;
    }

    public function sendSMS($phoneCode, $phoneNumber, $message)
    {
        if (! $this->gateway) {
            return false;
        }

        $to = self::destination($phoneCode, $phoneNumber);

        // $phoneNumber = '+91'.substr($to, -10);
        $response = $this->gateway->sendMessage($to, $message);

        return $response;
    }
}
