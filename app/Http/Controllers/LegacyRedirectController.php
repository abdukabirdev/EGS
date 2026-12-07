<?php

namespace App\Http\Controllers;

use App\Models\Solution;
use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Permanently redirects the addresses of the previous website on egsgroup.uz (`/page/avtoperevozki`, `/ru/page/railway`,
 * `/pages/services`, `/feedback`, ...) to the matching pages, so search engines move their rankings and old links keep
 * working. The old Russian pages had no prefix or `/ru/`; English and Uzbek ones lived under `/en/` and `/uz/`.
 */
class LegacyRedirectController extends Controller
{
    /**
     * The old `/page/{slug}` pages: a page name and its parameters. A service whose page is not published (yet) leads
     * to the services catalog instead.
     *
     * @var array<string, array{0: string, 1?: string}>
     */
    public const array PAGES = [
        'about' => ['about'],
        'avtoperevozki' => ['solutions.show', 'road-freight'],
        'aviaperevozki' => ['solutions.show', 'air-freight'],
        'ships-delivery' => ['solutions.show', 'ocean-freight'],
        'morskie-perevozki' => ['solutions.show', 'ocean-freight'],
        'railway' => ['solutions.show', 'rail-freight'],
        'multimodal-delivery' => ['solutions.show', 'multimodal-logistics'],
        'multimodalnye-perevozki' => ['solutions.show', 'multimodal-logistics'],
        'kurerskaya-sluzhba-' => ['solutions.show', 'courier-delivery'],
        'declaration-delivery' => ['solutions.show', 'customs-clearance'],
        'pereezd-kvartir' => ['solutions.index'],
        'trebuetsya-buhgalter-po-realizacii' => ['vacancies'],
        'menedzher-po-rabote-s-klientami' => ['vacancies'],
        'menedzher-po-rabote-s-holodnimi-klientami' => ['vacancies'],
        'logist-dispetcher' => ['vacancies'],
    ];

    /**
     * The old `/pages/{slug}` sections. The old news section listed the vacancies, so it leads to them.
     *
     * @var array<string, string>
     */
    public const array SECTIONS = [
        'services' => 'solutions.index',
        'certificates' => 'certificates',
        'news' => 'vacancies',
        'vacancies' => 'vacancies',
        'contacts' => 'contacts',
        'about' => 'about',
        'team' => 'team',
    ];

    /**
     * An old `/page/{slug}` page; unknown ones lead to the home page.
     */
    public function page(Request $request): RedirectResponse
    {
        $target = self::PAGES[(string) $request->route('slug')] ?? ['home'];
        $route = $target[0];
        $parameters = array_slice($target, 1);

        if ($route === 'solutions.show' && ! Solution::query()->whereIn('slug', $parameters)->where('is_active', true)->exists()) {
            return $this->redirectTo($request, 'solutions.index');
        }

        return $this->redirectTo($request, $route, $parameters);
    }

    /**
     * An old `/pages/{slug}` section; unknown ones lead to the home page.
     */
    public function section(Request $request): RedirectResponse
    {
        return $this->redirectTo($request, self::SECTIONS[(string) $request->route('slug')] ?? 'home');
    }

    public function feedback(Request $request): RedirectResponse
    {
        return $this->redirectTo($request, 'contacts');
    }

    /**
     * Any other old `/ru/...` address: Russian pages now have no prefix.
     */
    public function russian(Request $request): RedirectResponse
    {
        $path = trim((string) $request->route('path'), '/');
        $query = $request->getQueryString();

        return redirect()->to(url($path).($query ? "?{$query}" : ''), 301);
    }

    /**
     * @param  list<string>  $parameters
     */
    protected function redirectTo(Request $request, string $route, array $parameters = []): RedirectResponse
    {
        $locale = $request->route('oldLocale');

        return redirect()->to(Localization::route($route, $parameters, Localization::isSupported($locale) ? $locale : Localization::defaultLocale()), 301);
    }
}
