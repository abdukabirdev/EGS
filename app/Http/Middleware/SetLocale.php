<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Switches the website to the language of the page's URL (the route group passes it as the parameter).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        app()->setLocale(Localization::isSupported($locale) ? (string) $locale : Localization::fromPath($request->path()));

        return $next($request);
    }
}
