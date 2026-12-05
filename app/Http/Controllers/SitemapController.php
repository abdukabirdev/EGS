<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Support\Localization;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;

/**
 * The sitemap for search engines: every public page in every language it is written in, linked to its translations
 * (hreflang), with the date of its last change. Pages closed to search engines (the legal pages while their text is a
 * placeholder) are left out.
 */
class SitemapController extends Controller
{
    /**
     * Route names of the pages without a record behind them.
     *
     * @var list<string>
     */
    public const array PAGES = [
        'home', 'about', 'facts', 'solutions.index', 'directions.index', 'team', 'certificates', 'news.index', 'contacts', 'quote', 'privacy', 'terms',
    ];

    /**
     * Route names of the legal pages, listed only once the team opens them to search engines in the admin panel.
     *
     * @var list<string>
     */
    public const array LEGAL_PAGES = ['privacy', 'terms'];

    public function __invoke(): Response
    {
        $legalPagesIndexed = ! (bool) (Setting::group('legal_page')['noindex'] ?? true);

        $pages = collect(self::PAGES)
            ->reject(fn (string $route): bool => ! $legalPagesIndexed && in_array($route, self::LEGAL_PAGES, true))
            ->map(fn (string $route): array => ['route' => $route, 'record' => null]);

        $records = collect([
            'solutions.show' => Solution::query()->visible()->get(),
            'directions.show' => Direction::query()->visible()->get(),
            'news.show' => Post::query()->published()->get(),
        ])->flatMap(fn ($models, string $route) => $models->map(fn (Model $record): array => ['route' => $route, 'record' => $record]));

        $entries = $pages->concat($records)
            ->map(function (array $page): array {
                $record = $page['record'];
                $locales = $record ? $record->translatedLocales() : Localization::locales();

                return [
                    'urls' => collect($locales)
                        ->mapWithKeys(fn (string $locale): array => [$locale => Localization::route($page['route'], $record ? [$record] : [], $locale)])
                        ->all(),
                    'updated_at' => $record?->updated_at instanceof CarbonInterface ? $record->updated_at : null,
                ];
            })
            ->filter(fn (array $entry): bool => $entry['urls'] !== []);

        return response()
            ->view('sitemap', ['entries' => $entries, 'defaultLocale' => Localization::defaultLocale()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
