<?php

namespace App\Support;

/**
 * One way to write a customer's phone: the country code and the national
 * number as digits only, kept apart. "+880 1835-924457", "01835924457" and
 * "8801835924457" with code 880 are all ["880", "1835924457"].
 */
class PhoneNumber
{
    /**
     * @return array{0: ?string, 1: string} [country code digits or null, national number digits]
     */
    public static function normalize(?string $phoneCode, ?string $phone): array
    {
        $raw = trim((string) $phone);
        $digits = preg_replace('/\D+/', '', $raw);
        $code = DefaultPhoneCode::digits($phoneCode) ?? DefaultPhoneCode::get();
        $international = str_starts_with($raw, '+') || str_starts_with($digits, '00');

        if ($international) {
            $digits = ltrim($digits, '0');
        }

        // drop a country code typed in front of the number; without "+" only when
        // a full number is left, so a national number that merely starts with
        // the code's digits is kept
        if ($code !== null && str_starts_with($digits, $code)
            && ($international || strlen($digits) > strlen($code) + 6)) {
            $digits = substr($digits, strlen($code));
        }

        return [$code, ltrim($digits, '0')];
    }

    /** True when the login field holds an email rather than a phone. */
    public static function isEmail(?string $contact): bool
    {
        return str_contains((string) $contact, '@');
    }

    /**
     * Ways the same number may sit in rows saved before numbers were
     * normalized: as typed, digits only, or with the trunk zero.
     *
     * @return list<string>
     */
    public static function storedForms(string $national, ?string $typed = null): array
    {
        $forms = [$national, '0'.$national];
        if ($typed !== null) {
            $forms[] = trim($typed);
            $forms[] = preg_replace('/\D+/', '', $typed);
        }

        return array_values(array_unique(array_filter($forms, fn ($form) => $form !== '' && $form !== '0')));
    }
}
