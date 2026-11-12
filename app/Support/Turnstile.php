<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile, the captcha of the public forms. It is off until both keys are set in the environment,
 * and it can be switched off in the admin panel ("Защита форм"), e.g. on a domain that Cloudflare does not know.
 */
class Turnstile
{
    public const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'))
            && ! (Setting::group('protection')['captcha_disabled'] ?? false);
    }

    public static function siteKey(): string
    {
        return (string) config('services.turnstile.site_key');
    }

    /**
     * Get the widget language for the given website language; Uzbek is left to the visitor's browser.
     */
    public static function language(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'ru' => 'ru',
            'en' => 'en',
            default => 'auto',
        };
    }

    /**
     * Whether Cloudflare confirms the token the widget gave the visitor. When Cloudflare can't be reached,
     * the submission is let through (the rate limit and the honeypot still apply) so leads are not lost.
     */
    public static function verify(string $token, ?string $ip = null): bool
    {
        if (! static::enabled()) {
            return true;
        }

        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]));
        } catch (ConnectionException $exception) {
            Log::warning('Turnstile verification skipped: Cloudflare is unreachable.', ['error' => $exception->getMessage()]);

            return true;
        }

        if ($response->serverError()) {
            Log::warning('Turnstile verification skipped: Cloudflare returned an error.', ['status' => $response->status()]);

            return true;
        }

        return $response->json('success') === true;
    }
}
