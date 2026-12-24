<?php

namespace App\Providers;

use App\Http\Middleware\SetLocale;
use App\View\Composers\SiteLayoutComposer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        View::composer(['components.site.header', 'components.site.menu', 'components.site.footer', 'multimodal'], SiteLayoutComposer::class);

        // Livewire requests of a page keep the language of the page's URL.
        Livewire::addPersistentMiddleware([SetLocale::class]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // The live website builds every link, canonical and sitemap address from APP_URL, not from the host the request
        // came in on, so a request by the server's IP or through another proxy name never looks like a separate site.
        if (app()->isProduction() && filled(config('app.url'))) {
            URL::forceRootUrl(config()->string('app.url'));

            if (str_starts_with(config()->string('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
