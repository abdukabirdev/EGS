<?php

use App\Filament\Support\TranslatableTabs;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\RedirectToCanonicalHost;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ToggleContentComparison;
use App\Support\Localization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RedirectToCanonicalHost::class);
        $middleware->append(AddSecurityHeaders::class);
        $middleware->web(append: ToggleContentComparison::class);
        $middleware->encryptCookies(except: [TranslatableTabs::LANGUAGE_COOKIE]);

        // Set the language before route models are resolved, so a missing record shows the 404 page in the page's language.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Error pages of URLs that match no route are shown in the language of the URL prefix.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request): null {
            if ($request->route() === null) {
                app()->setLocale(Localization::fromPath($request->path()));
            }

            return null;
        });
    })->create();
