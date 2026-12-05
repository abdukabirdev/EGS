<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the duplicate addresses of a page to its main one, so search engines index one copy of every page: the `www.`
 * address goes to the main host from APP_URL (`www.egsgroup.uz/about` → `egsgroup.uz/about`), and an address through
 * the front controller drops it (`/index.php/about` → `/about`).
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

        if ($request->isMethodSafe() && preg_match('#^/index\.php(?=/|\?|$)#', $request->getRequestUri())) {
            $path = substr($request->getRequestUri(), strlen('/index.php'));

            return redirect()->away($request->getSchemeAndHttpHost().(str_starts_with($path, '/') ? $path : "/{$path}"), 301);
        }

        return $next($request);
    }
}
