<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * robots.txt: keeps crawlers out of the admin panel, explicitly welcomes the crawlers of AI search and assistants (so
 * the company can be cited in their answers) and points to the sitemap and the summary for language models. A copy of
 * the website that must not be indexed (staging, a demo) closes itself to every crawler.
 */
class RobotsController extends Controller
{
    /**
     * Crawlers of AI search engines and assistants, welcomed by name: some of them only crawl sites that allow them explicitly.
     *
     * @var list<string>
     */
    public const array AI_CRAWLERS = [
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User',
        'Google-Extended', 'Applebot-Extended', 'YandexAdditional', 'YandexAdditionalBot',
    ];

    public function __invoke(): Response
    {
        $lines = ! config()->boolean('app.indexable') ? ['User-agent: *', 'Disallow: /'] : [
            'User-agent: *',
            'Disallow: /admin',
            '',
            ...array_map(fn (string $crawler): string => "User-agent: {$crawler}", self::AI_CRAWLERS),
            'Allow: /',
            'Disallow: /admin',
            '',
            // Yandex: addresses that differ only by these tracking parameters are one page.
            'User-agent: Yandex',
            'Disallow: /admin',
            'Clean-param: utm_source&utm_medium&utm_campaign&utm_term&utm_content&gclid&yclid&fbclid',
            '',
            'Sitemap: '.route('sitemap'),
            '# Summary of the company for language models: '.route('llms'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
