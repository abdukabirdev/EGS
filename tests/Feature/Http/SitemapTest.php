<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;

test('lists every page in every language with its translations', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.url('/en/about').'</loc>', false)
        ->assertSee('<loc>'.url('/about').'</loc>', false)
        ->assertSee('<xhtml:link rel="alternate" hreflang="uz" href="'.url('/uz/about').'" />', false)
        ->assertDontSee('/vacancies', false);
});

test('lists the legal pages only once they are open to search engines', function () {
    $this->get('/sitemap.xml')->assertOk()->assertDontSee(url('/privacy'), false)->assertDontSee(url('/en/terms'), false);

    Setting::factory()->create(['key' => 'legal_page', 'value' => ['noindex' => false]]);

    $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url('/uz/privacy').'</loc>', false)->assertSee('<loc>'.url('/en/terms').'</loc>', false);
});

test('lists a record only in the languages it is written in, with the date of its last change', function () {
    $this->travelTo('2026-12-01 10:00');
    Post::factory()->create([
        'slug' => 'english-only',
        'title' => ['en' => 'English story', 'ru' => null, 'uz' => null],
        'content' => ['en' => '<p>Only in English.</p>', 'ru' => null, 'uz' => null],
    ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>'.url('/en/news/english-only').'</loc>', false)
        ->assertDontSee(url('/news/english-only'), false)
        ->assertDontSee(url('/uz/news/english-only'), false)
        ->assertSee('<lastmod>2026-12-01T10:00:00', false);
});

test('lists the visible services and published posts only', function () {
    Solution::factory()->create(['slug' => 'road-freight']);
    Solution::factory()->create(['slug' => 'hidden-service', 'is_active' => false]);
    Post::factory()->create(['slug' => 'published-story']);
    Post::factory()->draft()->create(['slug' => 'draft-story']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(url('/solutions/road-freight'), false)
        ->assertSee(url('/en/news/published-story'), false)
        ->assertDontSee('hidden-service', false)
        ->assertDontSee('draft-story', false);
});

test('keeps crawlers out of the admin panel and points them to the sitemap', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /admin', false)
        ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
});

test('closes a copy of the website that must not be indexed to every crawler', function () {
    config(['app.indexable' => false]);

    $this->get('/robots.txt')->assertOk()->assertSee('User-agent: *
Disallow: /
', false)->assertDontSee('Sitemap:', false);
    $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('lets the live website be indexed', function () {
    $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
});

test('tells Yandex that tracking parameters do not make another page', function () {
    $this->get('/robots.txt')->assertOk()->assertSeeInOrder(['User-agent: Yandex', 'Clean-param: utm_source&utm_medium'], false);
});

test('welcomes the crawlers of AI search and assistants', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSeeInOrder(['User-agent: GPTBot', 'User-agent: PerplexityBot', 'Allow: /'], false)
        ->assertSee(url('/llms.txt'), false);
});

test('summarises the company for language models', function () {
    Solution::factory()->create(['slug' => 'road-freight', 'title' => ['ru' => 'Автоперевозки'], 'summary' => ['ru' => 'FTL и LTL по СНГ и Европе.']]);
    Solution::factory()->create(['slug' => 'hidden-service', 'is_active' => false]);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertSee('# EGS Group', false)
        ->assertSee('Eastline General Services Group', false)
        ->assertSee('- [Автоперевозки]('.url('/solutions/road-freight').'): FTL и LTL по СНГ и Европе.', false)
        ->assertDontSee('hidden-service', false);
});

test('sends the browser security headers', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('ignores a forwarded IP address unless it comes from a trusted proxy', function () {
    config(['trustedproxy.proxies' => null]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->withHeader('X-Forwarded-For', '6.6.6.6')
        ->get('/up');

    expect(request()->ip())->toBe('203.0.113.9');

    config(['trustedproxy.proxies' => '10.0.0.1']);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeader('X-Forwarded-For', '6.6.6.6, 198.51.100.7')
        ->get('/up');

    expect(request()->ip())->toBe('198.51.100.7');
});
