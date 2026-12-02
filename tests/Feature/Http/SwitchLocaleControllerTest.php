<?php

use App\Models\Post;
use App\Support\Localization;

test('serves Russian pages without a prefix and the other languages under their code', function () {
    $this->get('/about')->assertOk()->assertSee('<html lang="ru">', false);
    $this->get('/en/about')->assertOk()->assertSee('<html lang="en">', false);
    $this->get('/uz/about')->assertOk()->assertSee('<html lang="uz-Latn">', false);
});

test('returns 404 for an unsupported language prefix', function () {
    $this->get('/de/about')->assertNotFound();
    $this->get('/ru/about')->assertStatus(301)->assertRedirect(url('/about'));
});

test('links the language switcher to the same page in each language, keeping the query string', function () {
    $this->get('/news?category=customs')
        ->assertOk()
        ->assertSee('href="'.url('/en/news?category=customs').'"', false)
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
    $this->get('/contacts')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/contacts').'">', false)
        ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/en/contacts').'">', false)
        ->assertSee('<link rel="alternate" hreflang="uz" href="'.url('/uz/contacts').'">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/contacts').'">', false)
        ->assertSee('<meta property="og:locale" content="ru_RU">', false);
});

test('shows the 404 page in the language of the URL', function () {
    $this->get('/uz/no-such-page')
        ->assertNotFound()
        ->assertSee('<html lang="uz-Latn">', false)
        ->assertSeeText('Sahifa topilmadi');

    $this->get('/news/no-such-post')
        ->assertNotFound()
        ->assertSeeText('Страница не найдена');
});

test('generates localized URLs for a page', function () {
    expect(localized_route('about', locale: 'ru'))->toBe(url('/about'))
        ->and(localized_route('about', locale: 'en'))->toBe(url('/en/about'))
        ->and(Localization::fromPath('uz/news'))->toBe('uz')
        ->and(Localization::fromPath('en/news'))->toBe('en')
        ->and(Localization::fromPath('admin'))->toBe('ru');
});
