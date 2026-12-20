<?php

namespace App\Services;

use App\Models\WhatsAppConfig;
use App\Support\DefaultPhoneCode;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp messages through WA-SendPilot (https://wasendpilot.com/api-docs).
 *
 * Official mode sends approved templates (/messages/template), which is what
 * WhatsApp requires for anything we initiate such as OTPs. Unofficial mode
 * sends plain text (/messages/text), which WhatsApp only delivers inside the
 * 24 hours after the recipient last wrote to the number.
 */
class WaSendPilotService
{
    public ?string $lastError = null;

    public function __construct(private ?WhatsAppConfig $config = null)
    {
        $this->config ??= WhatsAppConfig::current();
    }

    public function isConfigured(): bool
    {
        return (bool) $this->config?->isUsable();
    }

    /**
     * Send an OTP for a message kind (see WhatsAppTemplates). Official mode
     * needs a template mapped for that kind; unofficial mode sends $text.
     */
    public function sendOtp(string $kind, ?string $phoneCode, string $phone, string $otp, string $text): bool
    {
        return $this->sendMessage($kind, $phoneCode, $phone, [$otp], $text);
    }

    /**
     * Send any message kind: the kind's approved template with $variables in
     * official mode, or $text in unofficial mode.
     *
     * @param  array<int, string>  $variables  positional values for {{1}}, {{2}}, ...
     * @param  string|null  $reference  idempotency key: the same key is only ever sent once, so it
     *                                  must be unique per message (retries of one message reuse it)
     */
    public function sendMessage(string $kind, ?string $phoneCode, string $phone, array $variables, string $text, ?string $reference = null): bool
    {
        if (! $this->isConfigured()) {
            $this->lastError = 'WhatsApp is not configured.';

            return false;
        }

        $to = self::toNumber($phoneCode, $phone);
        if ($to === null) {
            $this->lastError = 'Invalid phone number.';

            return false;
        }

        if ($this->config->isOfficial()) {
            $template = $this->config->template($kind);
            if ($template === null) {
                $this->lastError = "No WhatsApp template is set for '{$kind}'.";
                Log::warning('WA-SendPilot: no template mapped for message kind.', ['kind' => $kind]);

                return false;
            }

            return $this->sendTemplate($to, $template, $variables, self::reference($kind, $to, $variables, $text, $reference)) !== null;
        }

        return $this->sendText($to, $text, self::reference($kind, $to, $variables, $text, $reference)) !== null;
    }

    /**
     * The client_reference_id. It used to be "<kind>-<number>", the same for every message of
     * a kind to a person, so after the first one the API refused the rest (IDEMPOTENCY_CONFLICT).
     * Now: the caller's key when given, else one built from the message and a 10-minute window:
     * a quick retry of the same message is still recognised, while the same text sent again later
     * (an order moved back to a status, a rider offered the same order twice) is a new message.
     */
    private static function reference(string $kind, string $to, array $variables, string $text, ?string $reference): string
    {
        $key = $reference ?? substr(sha1($text."\0".implode("\0", $variables)."\0".intdiv(time(), 600)), 0, 16);

        return substr($kind, 0, 30).'-'.$to.'-'.$key;
    }

    /** @return array<string, mixed>|null the API data on success */
    public function sendText(string $to, string $message, ?string $reference = null): ?array
    {
        return $this->post('/messages/text', array_filter([
            'instance_id' => $this->config->instance_id,
            'to' => $to,
            'message' => $message,
            'client_reference_id' => $reference,
        ]));
    }

    /**
     * @param  array<int, string>  $variables  positional values for {{1}}, {{2}}, ...
     * @return array<string, mixed>|null the API data on success
     */
    public function sendTemplate(string $to, string $template, array $variables = [], ?string $reference = null): ?array
    {
        // The API rejects variables that contain line breaks or tabs.
        $variables = array_map(fn ($v) => trim(preg_replace('/[\r\n\t]+/', ' ', (string) $v)), $variables);

        return $this->post('/messages/template', array_filter([
            'instance_id' => $this->config->instance_id,
            'to' => $to,
            'template' => $template,
            'language' => $this->config->language ?: 'en_US',
            'variables' => array_values($variables),
            'client_reference_id' => $reference,
        ], fn ($v) => $v !== null && $v !== ''));
    }

    /** Plan state from GET /subscription, or null (see lastError). */
    public function subscription(): ?array
    {
        $this->lastError = null;

        if (! filled($this->config?->api_key)) {
            $this->lastError = 'API key is missing.';

            return null;
        }

        try {
            $response = $this->client()->get('/subscription');
        } catch (\Throwable $e) {
            $this->lastError = 'Could not reach WA-SendPilot: '.$e->getMessage();

            return null;
        }

        return $this->handle($response);
    }

    /**
     * Recipient as WA-SendPilot wants it: country code + number, digits only,
     * no "+" and no trunk zero (0200599315 with code 233 -> 233200599315).
     */
    public static function toNumber(?string $phoneCode, string $phone): ?string
    {
        $raw = trim($phone);
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($raw, '+') || str_starts_with($digits, '00')) {
            $number = ltrim($digits, '0');
        } else {
            $code = DefaultPhoneCode::digits($phoneCode) ?? DefaultPhoneCode::get();
            $local = ltrim($digits, '0');

            if ($code === null) {
                $number = $digits; // nothing to add; hope the number already carries a code
            } elseif (str_starts_with($digits, $code) && strlen($digits) > strlen($code) + 6) {
                $number = $digits; // already has the country code
            } else {
                $number = $code.$local;
            }
        }

        return strlen($number) >= 9 ? $number : null;
    }

    private function post(string $path, array $body): ?array
    {
        $this->lastError = null;

        try {
            $response = $this->client()->post($path, $body);
        } catch (\Throwable $e) {
            $this->lastError = 'Could not reach WA-SendPilot: '.$e->getMessage();
            Log::error('WA-SendPilot: request failed.', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }

        $data = $this->handle($response);

        if ($data === null) {
            Log::error('WA-SendPilot: message rejected.', ['path' => $path, 'to' => $body['to'] ?? null, 'error' => $this->lastError]);
        }

        return $data;
    }

    /** 2xx with success=true -> data; otherwise records the API's error. */
    private function handle(Response $response): ?array
    {
        $json = $response->json();

        if ($response->successful() && ($json['success'] ?? false)) {
            return $json['data'] ?? [];
        }

        $code = $json['error']['code'] ?? 'HTTP_'.$response->status();
        $message = $json['error']['message'] ?? ($json['message'] ?? $response->body());
        $this->lastError = $code.': '.$message;

        return null;
    }

    private function client()
    {
        return Http::withToken((string) $this->config->api_key)
            ->acceptJson()
            ->timeout(15)
            ->baseUrl(rtrim((string) config('services.wasendpilot.base_url', 'https://api.wasendpilot.com/v1'), '/'));
    }
}
