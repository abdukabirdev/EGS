<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Post;
use App\Models\Solution;
use App\Support\Localization;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * The sitemap for search engines: every public page in every language, linked to its translations (hreflang).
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

    public function __invoke(): Response
    {
        $pages = collect(self::PAGES)->map(fn (string $route): array => ['route' => $route, 'parameters' => [], 'updated_at' => null]);

        $solutions = Solution::query()->visible()->get(['id', 'slug', 'updated_at'])
            ->map(fn (Solution $solution): array => ['route' => 'solutions.show', 'parameters' => [$solution], 'updated_at' => $solution->updated_at]);

        $directions = Direction::query()->visible()->get(['id', 'slug', 'updated_at'])
            ->map(fn (Direction $direction): array => ['route' => 'directions.show', 'parameters' => [$direction], 'updated_at' => $direction->updated_at]);

        $posts = Post::query()->published()->get(['id', 'slug', 'updated_at'])
            ->map(fn (Post $post): array => ['route' => 'news.show', 'parameters' => [$post], 'updated_at' => $post->updated_at]);

        $entries = $pages->concat($solutions)->concat($directions)->concat($posts)
            ->map(fn (array $page): array => [
                'urls' => collect(Localization::locales())
                    ->mapWithKeys(fn (string $locale): array => [$locale => Localization::route($page['route'], $page['parameters'], $locale)])
                    ->all(),
                'updated_at' => $page['updated_at'] instanceof Carbon ? $page['updated_at'] : null,
            ]);

        return response()
            ->view('sitemap', ['entries' => $entries, 'defaultLocale' => Localization::defaultLocale()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
