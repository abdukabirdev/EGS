<?php

use App\Models\Post;
use App\Support\Localization;

test('serves English pages without a prefix and the other languages under their code', function () {
    $this->get('/about')->assertOk()->assertSee('<html lang="en">', false);
    $this->get('/ru/about')->assertOk()->assertSee('<html lang="ru">', false);
    $this->get('/uz/about')->assertOk()->assertSee('<html lang="uz-Latn">', false);
});

test('returns 404 for an unsupported language prefix', function () {
    $this->get('/de/about')->assertNotFound();
    $this->get('/en/about')->assertNotFound();
});

test('links the language switcher to the same page in each language, keeping the query string', function () {
    $this->get('/ru/news?category=customs')
        ->assertOk()
        ->assertSee('href="'.url('/news?category=customs').'"', false)
        ->assertSee('href="'.url('/uz/news?category=customs').'"', false);
});

test('links the pages of a language to pages in the same language', function () {
    $post = Post::factory()->create();

    $this->get('/uz/news')
        ->assertOk()
        ->assertSee('href="'.url("/uz/news/{$post->slug}").'"', false)
        ->assertSee('href="'.url('/uz/contacts').'"', false);
});

test('names every language version of the page for search engines', function () {
    $this->get('/ru/contacts')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/ru/contacts').'">', false)
        ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/contacts').'">', false)
        ->assertSee('<link rel="alternate" hreflang="uz" href="'.url('/uz/contacts').'">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/contacts').'">', false)
        ->assertSee('<meta property="og:locale" content="ru_RU">', false);
});

test('shows the 404 page in the language of the URL', function () {
    $this->get('/uz/no-such-page')
        ->assertNotFound()
        ->assertSee('<html lang="uz-Latn">', false)
        ->assertSeeText('Sahifa topilmadi');

    $this->get('/ru/news/no-such-post')
        ->assertNotFound()
        ->assertSeeText('Страница не найдена');
});

test('generates localized URLs for a page', function () {
    expect(localized_route('about', locale: 'en'))->toBe(url('/about'))
        ->and(localized_route('about', locale: 'ru'))->toBe(url('/ru/about'))
        ->and(Localization::fromPath('uz/news'))->toBe('uz')
        ->and(Localization::fromPath('admin'))->toBe('en');
});
