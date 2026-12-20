<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API code picks texts with exact checks such as `$lang !== 'en'` (2nd-language fields for
 * anything not English) and `$lang == 'ar'`. A header of "En" (the live APP_LOCALE was "En"),
 * "en-US" or "en-GB,en;q=0.9" failed those checks and every text came back in the 2nd language.
 * Here the header is cut to its first language and its main part ("en-US" -> "en"), and the two
 * languages the code checks by name, English and Arabic, are lower-cased. Other languages keep
 * their stored spelling (their files are named that way, e.g. "El").
 */
class NormalizeAcceptLanguage
{
    private const BY_NAME = ['en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $raw = (string) $request->headers->get('Accept-Language', '');

        if ($raw !== '') {
            $first = trim(explode(';', explode(',', $raw)[0])[0]);
            $main = trim(explode('-', str_replace('_', '-', $first))[0]);

            $normal = in_array(strtolower($main), self::BY_NAME, true) ? strtolower($main) : $main;

            if ($normal !== '' && $normal !== $raw) {
                $request->headers->set('Accept-Language', $normal);
            }
        }

        return $next($request);
    }
}
