<?php

namespace App\Support;

/**
 * The country calling code used when a phone number arrives without one:
 * Admin → Business Setup → Default Phone Code, else DEFAULT_PHONE_CODE in
 * .env. Returned as digits only ("233"), or null when nothing is set.
 */
class DefaultPhoneCode
{
    public static function get(): ?string
    {
        $code = generaleSetting('setting')?->default_phone_code
            ?: config('services.sms.default_phone_code');

        return self::digits($code);
    }

    /** "+233" / " 233 " → "233"; empty → null. */
    public static function digits(?string $code): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $code);

        return $digits === '' ? null : $digits;
    }
}
