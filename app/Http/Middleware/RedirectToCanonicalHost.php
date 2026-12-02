<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the `www.` address of the website to the main one from APP_URL (`www.egsgroup.uz/about` → `egsgroup.uz/about`),
 * so search engines index one copy of every page.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $appUrl = config()->string('app.url');
        $canonicalHost = (string) parse_url($appUrl, PHP_URL_HOST);

        if ($canonicalHost !== '' && $request->getHost() === "www.{$canonicalHost}") {
            $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: $request->getScheme();

            return redirect()->away("{$scheme}://{$canonicalHost}{$request->getRequestUri()}", 301);
        }

        return $next($request);
    }
}
