<?php

use App\Filament\Resources\Solutions\Pages\EditSolution;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * @return list<array<string, mixed>>
 */
function structuredData(TestResponse $response): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);

    return json_decode($matches[1] ?? '{}', true)['@graph'] ?? [];
}

/**
 * @return array<string, mixed>|null
 */
function structuredNode(TestResponse $response, string $type): ?array
{
    return collect(structuredData($response))->firstWhere('@type', $type);
}

test('describes the company and the website on every page', function () {
    Setting::factory()->create(['key' => 'contacts', 'value' => ['phone' => '+998 71 200 08 06', 'linkedin' => 'https://www.linkedin.com/company/egs']]);
    Setting::factory()->create(['key' => 'seo', 'value' => ['tax_id' => '123456789']]);
    Office::factory()->create(['city' => ['en' => 'Tashkent', 'ru' => 'Ташкент'], 'is_head_office' => true, 'latitude' => '41.316', 'longitude' => '69.248']);

    $response = $this->get(route('home'))->assertOk();
    $organization = structuredNode($response, 'Organization');

    expect($organization)
        ->name->toBe('EGS Group')
        ->legalName->toBe('Eastline General Services Group')
        ->foundingDate->toBe('2013')
        ->taxID->toBe('123456789')
        ->telephone->toBe('+998 71 200 08 06')
        ->sameAs->toBe(['https://www.linkedin.com/company/egs'])
        ->and($organization['address']['addressLocality'])->toBe('Ташкент')
        ->and($organization['department'][0]['geo']['latitude'])->toBe(41.316)
        ->and(structuredNode($response, 'WebSite')['inLanguage'])->toBe('ru');
});

test('describes a service page with its breadcrumbs and its own search title', function () {
    $solution = Solution::factory()->create([
        'slug' => 'road-freight',
        'title' => ['en' => 'Road freight', 'ru' => 'Автоперевозки'],
        'seo_title' => ['ru' => 'Автоперевозки из Китая в Ташкент — EGS Group'],
        'seo_description' => ['ru' => 'Доставка грузов автотранспортом за 12–18 дней.'],
    ]);

    $response = $this->get(route('solutions.show', $solution))
        ->assertOk()
        ->assertSee('<title>Автоперевозки из Китая в Ташкент — EGS Group</title>', false)
        ->assertSee('<meta name="description" content="Доставка грузов автотранспортом за 12–18 дней.">', false);

    expect(structuredNode($response, 'Service'))->name->toBe('Автоперевозки')
        ->and(array_column(structuredNode($response, 'BreadcrumbList')['itemListElement'], 'item'))
        ->toBe([url('/'), url('/solutions'), url('/solutions/road-freight')]);
});

test('falls back to the heading with the company name when no search title is set', function () {
    $solution = Solution::factory()->create(['title' => ['en' => 'Rail freight', 'ru' => 'Ж/д перевозки']]);

    $this->get(route('en.solutions.show', $solution))->assertSee('<title>Rail freight — EGS Group</title>', false);
});

test('describes an article with its dates', function () {
    $post = Post::factory()->create(['title' => ['en' => 'Middle Corridor in 2026'], 'published_at' => '2026-11-20 10:00:00']);

    $article = structuredNode($this->get(route('en.news.show', $post))->assertOk(), 'NewsArticle');

    expect($article)->headline->toBe('Middle Corridor in 2026')
        ->and($article['datePublished'])->toStartWith('2026-11-20');
});

test('lists the questions of the about page for search engines and AI assistants', function () {
    Faq::factory()->create(['question' => ['en' => 'Can my cargo be insured?'], 'answer' => ['en' => '<p>Yes, for its full value.</p>']]);

    $faq = structuredNode($this->get(route('en.about'))->assertOk(), 'FAQPage');

    expect($faq['mainEntity'][0])->name->toBe('Can my cargo be insured?')
        ->and($faq['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Yes, for its full value.');
});

test('uses the search title and description of a page of texts', function () {
    Setting::factory()->create(['key' => 'contacts_page', 'value' => [
        'title' => ['ru' => 'Контакты', 'en' => "Contact\nEGS Group"],
        'seo_title' => ['ru' => 'Контакты EGS Group в Ташкенте'],
    ]]);

    $this->get(route('contacts'))->assertSee('<title>Контакты EGS Group в Ташкенте</title>', false);
    $this->get(route('en.contacts'))->assertSee('<title>Contact EGS Group — EGS Group</title>', false);
});

test('hides the legal pages from search engines until their text is final', function () {
    $this->get(route('privacy'))->assertSee('<meta name="robots" content="noindex, follow">', false);

    Setting::factory()->create(['key' => 'legal_page', 'value' => ['noindex' => false]]);

    $this->get(route('privacy'))->assertDontSee('name="robots"', false);
});

test('saves the search title of a service in the admin panel', function () {
    $this->actingAs(User::factory()->create());
    $solution = Solution::factory()->create();

    Livewire::test(EditSolution::class, ['record' => $solution->getRouteKey()])
        ->fillForm(['seo_title.ru' => 'Авиаперевозки из Ташкента — EGS Group'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($solution->refresh()->translate('seo_title', 'ru'))->toBe('Авиаперевозки из Ташкента — EGS Group');
});

test('answers the questions about a service on its page and for search engines', function () {
    $solution = Solution::factory()->create(['faqs' => [
        ['question' => ['ru' => 'Сколько едет груз из Китая?', 'en' => 'How long from China?'], 'answer' => ['ru' => '12–18 дней.', 'en' => '12–18 days.']],
        ['question' => ['ru' => 'Без ответа'], 'answer' => ['ru' => '']],
    ]]);

    $response = $this->get(route('solutions.show', $solution))
        ->assertOk()
        ->assertSeeText('Вопросы и ответы')
        ->assertSeeText('Сколько едет груз из Китая?')
        ->assertDontSeeText('Без ответа');

    expect(structuredNode($response, 'FAQPage')['mainEntity'])->toHaveCount(1);
});

test('sends another spelling of a slug to the page address', function () {
    // MySQL finds the record by any letter case; the in-memory database of the tests does not, so the check is called directly.
    Route::get('/slug-probe/{slug}', function (): string {
        Seo::redirectToOwnSlug('slug', 'road-freight', url('/en/solutions/road-freight'));

        return 'own address';
    });

    $this->get('/slug-probe/Road-Freight')->assertStatus(301)->assertRedirect(url('/en/solutions/road-freight'));
    $this->get('/slug-probe/road-freight')->assertOk()->assertSee('own address');

    Solution::factory()->create(['slug' => 'road-freight']);

    $this->get('/en/solutions/road-freight')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/en/solutions/road-freight').'">', false);
});

test('keeps a record out of search engines in a language it is not written in', function () {
    Post::factory()->create([
        'slug' => 'english-only',
        'title' => ['en' => 'English story', 'ru' => null, 'uz' => null],
        'content' => ['en' => '<p>Only in English.</p>', 'ru' => null, 'uz' => null],
    ]);

    $this->get('/uz/news/english-only')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertDontSee('<link rel="alternate" hreflang', false)
        ->assertDontSee('<link rel="canonical"', false);

    $this->get('/en/news/english-only')
        ->assertOk()
        ->assertDontSee('<meta name="robots"', false)
        ->assertDontSee('<link rel="alternate" hreflang="uz"', false);
});

test('never shows a search title in another language', function () {
    Solution::factory()->create([
        'slug' => 'road-freight',
        'title' => ['en' => 'Road freight', 'ru' => 'Автоперевозки', 'uz' => 'Avtomobil tashuvi'],
        'seo_title' => ['en' => 'Road freight from Europe — EGS'],
    ]);

    $this->get('/solutions/road-freight')->assertOk()->assertSee('<title>Автоперевозки — EGS Group</title>', false);
    $this->get('/en/solutions/road-freight')->assertOk()->assertSee('<title>Road freight from Europe — EGS</title>', false);
});

test('gives every office its country, postal code and opening hours', function () {
    Office::factory()->create([
        'city' => ['en' => 'Vilnius', 'ru' => 'Вильнюс'],
        'address' => ['en' => 'Ugniagesių g. 14, LT-02244 Vilnius, Lithuania', 'ru' => 'ул. Угнягясю, 14, LT-02244 Вильнюс, Литва'],
        'working_hours' => ['en' => 'Mon–Fri, 09:00–18:00'],
    ]);

    $office = structuredNode($this->get(route('home'))->assertOk(), 'Organization')['department'][0];

    expect($office)
        ->openingHours->toBe('Mo-Fr 09:00-18:00')
        ->and($office['address'])->toMatchArray(['addressCountry' => 'LT', 'postalCode' => 'LT-02244']);
});

test('leaves the questions out of the about page data when there are none', function () {
    expect(structuredNode($this->get(route('about'))->assertOk(), 'FAQPage'))->toBeNull();
});
