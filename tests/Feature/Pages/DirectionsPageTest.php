<?php

use App\Filament\Resources\Directions\Pages\CreateDirection;
use App\Filament\Resources\Directions\Pages\ListDirections;
use App\Models\Direction;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * @return list<array<string, mixed>>
 */
function directionGraph(TestResponse $response): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);

    return json_decode($matches[1] ?? '{}', true)['@graph'] ?? [];
}

test('lists the published directions with links to their pages', function () {
    $china = Direction::factory()->create(['slug' => 'china', 'title' => ['ru' => 'Грузоперевозки из Китая в Узбекистан'], 'transit_time' => ['ru' => 'от 10 до 25 дней']]);
    Direction::factory()->inactive()->create(['title' => ['ru' => 'Скрытое направление']]);
    Setting::factory()->create(['key' => 'directions_page', 'value' => ['title' => ['ru' => 'Направления перевозок']]]);

    $this->get(route('directions.index'))
        ->assertOk()
        ->assertSee('<title>Направления перевозок — EGS Group</title>', false)
        ->assertSeeText('Грузоперевозки из Китая в Узбекистан')
        ->assertSeeText('от 10 до 25 дней')
        ->assertSee(route('directions.show', $china), false)
        ->assertDontSeeText('Скрытое направление');

    $this->get(route('solutions.index'))->assertOk()->assertSee(route('directions.show', $china), false);
});

test('shows a direction with its ways to ship, questions and links to the services', function () {
    $direction = Direction::factory()->create([
        'slug' => 'turkey',
        'country' => ['ru' => 'Турция', 'en' => 'Turkey'],
        'title' => ['ru' => 'Грузоперевозки из Турции в Узбекистан'],
        'overview_body' => ['ru' => "Первый абзац.\n\nВторой абзац."],
        'options' => [['icon' => 'truck', 'title' => ['ru' => 'Автодоставка'], 'text' => ['ru' => 'Обычно 8–14 дней.']]],
        'faqs' => [['question' => ['ru' => 'Сколько едет груз из Стамбула?'], 'answer' => ['ru' => 'Обычно 8–14 дней.']]],
        'seo_title' => ['ru' => 'Доставка из Турции — EGS Group'],
    ]);
    $other = Direction::factory()->create(['title' => ['ru' => 'Грузоперевозки из Китая']]);
    $solution = Solution::factory()->create(['title' => ['ru' => 'Автоперевозки']]);

    $response = $this->get(route('directions.show', $direction))
        ->assertOk()
        ->assertSee('<title>Доставка из Турции — EGS Group</title>', false)
        ->assertSeeTextInOrder(['Грузоперевозки из Турции в Узбекистан', 'Первый абзац.', 'Второй абзац.', 'Автодоставка', 'Сколько едет груз из Стамбула?'])
        ->assertSee(route('solutions.show', $solution), false)
        ->assertSee(route('directions.show', $other), false)
        ->assertSee(e(route('quote', ['from' => 'Турция'])), false);

    $nodes = collect(directionGraph($response));

    expect($nodes->firstWhere('@type', 'Service'))
        ->name->toBe('Грузоперевозки из Турции в Узбекистан')
        ->areaServed->toBe(['Турция', 'Узбекистан'])
        ->and($nodes->firstWhere('@type', 'FAQPage')['mainEntity'])->toHaveCount(1)
        ->and(array_column($nodes->firstWhere('@type', 'BreadcrumbList')['itemListElement'], 'item'))
        ->toBe([url('/'), url('/directions'), url('/directions/turkey')]);
});

test('hides an unpublished direction', function () {
    $direction = Direction::factory()->inactive()->create();

    $this->get(route('directions.show', $direction))->assertNotFound();
});

test('lists the directions in the sitemap and in llms.txt in every language', function () {
    Direction::factory()->create(['slug' => 'china', 'title' => ['ru' => 'Грузоперевозки из Китая в Узбекистан']]);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertSee(url('/directions/china'), false)
        ->assertSee(url('/en/directions/china'), false)
        ->assertSee(url('/uz/directions'), false);

    $this->get(route('llms'))->assertOk()->assertSee('[Грузоперевозки из Китая в Узбекистан]('.url('/directions/china').')', false);
});

test('creates a direction in the admin panel and shows it as not reviewed', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateDirection::class)
        ->fillForm([
            'country.en' => 'Kazakhstan',
            'title.en' => 'Freight from Kazakhstan to Uzbekistan',
        ])
        ->assertSchemaStateSet(['slug' => 'kazakhstan'])
        ->call('create')
        ->assertHasNoFormErrors();

    $direction = Direction::query()->sole();

    expect($direction->slug)->toBe('kazakhstan')
        ->and($direction->isReviewed())->toBeFalse();

    Livewire::test(ListDirections::class)->assertCanSeeTableRecords([$direction]);
});
