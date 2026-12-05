<?php

use App\Enums\FeatureIcon;
use App\Filament\Pages\ManageSolutionsPage;
use App\Filament\Resources\Offices\Pages\ListOffices;
use App\Filament\Support\ContentReviewStatus;
use App\Models\ContentReview;
use App\Models\Direction;
use App\Models\Office;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\User;
use Database\Seeders\HomePageSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\SeoContentSeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
});

test('replaces the design texts with the search-optimised drafts', function () {
    $this->seed(HomePageSeeder::class);
    $this->seed(SeoContentSeeder::class);

    expect(Setting::group('hero'))
        ->title->toMatchArray(['ru' => 'Международные грузоперевозки в Узбекистан и из Узбекистана'])
        ->seo_title->toMatchArray(['ru' => 'Грузоперевозки в Узбекистан и из Узбекистана — EGS Group'])
        ->and(Setting::group('advantages')['heading']['ru'])->toBe('Почему выбирают EGS Group')
        ->and(Setting::group('news')['heading']['en'])->toBe('Latest logistics news and guides');

    $this->get(route('home'))->assertSee('<title>Грузоперевозки в Узбекистан и из Узбекистана — EGS Group</title>', false);
});

test('keeps the texts the team has already written', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['ru' => 'Свой заголовок', 'en' => 'EASTLINE GENERAL SERVICES GROUP']]]);

    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    expect(Setting::group('hero')['title'])->toMatchArray([
        'ru' => 'Свой заголовок',
        'en' => 'International freight to and from Uzbekistan',
    ]);
});

test('adds the customs clearance service once, after the existing services', function () {
    Solution::factory()->create(['sort_order' => 6]);

    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    $customs = Solution::query()->where('slug', 'customs-clearance')->sole();

    expect($customs)
        ->sort_order->toBe(7)
        ->show_on_home->toBeFalse()
        ->and($customs->translate('title', 'ru'))->toBe('Таможенное оформление')
        ->and($customs->faqs)->toHaveCount(6);

    $this->get('/page/declaration-delivery')->assertRedirect(url('/solutions/customs-clearance'));
    $this->get(route('solutions.show', $customs))->assertOk()->assertSeeText('Сколько стоит растаможка груза?');
});

test('adds the pages of the six shipping directions once, keeping the ones the team has written', function () {
    Direction::factory()->create(['slug' => 'china', 'title' => ['ru' => 'Свой заголовок'], 'sort_order' => 3]);

    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    expect(Direction::query()->orderBy('sort_order')->pluck('slug')->all())
        ->toBe(['china', 'turkey', 'russia', 'europe', 'kazakhstan-central-asia', 'south-korea'])
        ->and(Direction::query()->where('slug', 'china')->sole()->translate('title', 'ru'))->toBe('Свой заголовок');

    foreach (Direction::query()->where('slug', '!=', 'china')->get() as $direction) {
        expect($direction->faqs)->toHaveCount(6)
            ->and(mb_strlen($direction->translate('seo_title', 'ru')))->toBeLessThanOrEqual(70)
            ->and(mb_strlen($direction->translate('seo_description', 'ru')))->toBeLessThanOrEqual(200)
            ->and($direction->translate('title', 'uz'))->not->toBeEmpty();

        $this->get(route('directions.show', $direction))->assertOk()->assertSeeText($direction->translate('title', 'ru'));
    }

    $this->get(route('directions.index'))->assertOk()->assertSee('<title>Грузоперевозки из Китая, Турции, России, Европы в Узбекистан — EGS Group</title>', false);
});

test('gives the Tashkent office its street and the main phone, and adds the missing offices empty and hidden', function () {
    $this->seed(SitePagesSeeder::class);
    $tashkent = Office::query()->where('city->en', 'Tashkent')->sole();
    $istanbul = Office::factory()->create(['city' => ['en' => 'Istanbul'], 'phone' => '+90 212 000 00 00']);

    $this->seed(SeoContentSeeder::class);

    expect($tashkent->refresh())
        ->phone->toBe('+998 94 660 26 96')
        ->and($tashkent->translate('address', 'ru'))->toStartWith('ул. Ботира Закирова, 1А/1, Б/Ц Nest One')
        ->and($istanbul->refresh()->phone)->toBe('+90 212 000 00 00');

    expect(Office::query()->count())->toBe(SeoContentSeeder::OFFICE_COUNT)
        ->and(Office::query()->visible()->whereNull('phone')->count())->toBe(0);

    $this->actingAs(User::factory()->create());
    Livewire::test(ListOffices::class)->assertCountTableRecords(SeoContentSeeder::OFFICE_COUNT);
    $this->get(route('contacts'))->assertOk();

    $tashkent->update(['phone' => '+998 71 000 00 00']);
    $this->seed(SeoContentSeeder::class);

    expect($tashkent->refresh()->phone)->toBe('+998 71 000 00 00')
        ->and(Office::query()->count())->toBe(SeoContentSeeder::OFFICE_COUNT);
});

test('moves the earlier address draft with the house number 1А to the full number 1А/1', function () {
    Setting::factory()->create(['key' => 'company', 'value' => ['office_address' => [
        'ru' => 'Ташкент, Шайхантаурский район, ул. Ботира Закирова, 1А, Б/Ц Nest One, блок E, 5 этаж',
        'en' => 'Our own address',
    ]]]);

    $this->seed(SeoContentSeeder::class);

    expect(Setting::group('company')['office_address'])->toMatchArray([
        'ru' => 'Ташкент, Шайхантаурский район, ул. Ботира Закирова, 1А/1, Б/Ц Nest One, блок E, 5 этаж',
        'en' => 'Our own address',
    ]);
});

test('expands the six services of the design and keeps what the team has changed', function () {
    $this->seed(HomePageSeeder::class);
    $air = Solution::query()->where('slug', 'air-freight')->sole();
    $air->update(['overview_body' => [...$air->overview_body, 'ru' => 'Свой текст']]);
    $road = Solution::query()->where('slug', 'road-freight')->sole();
    $road->markReviewed();

    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    $services = Solution::query()->whereIn('slug', ['road-freight', 'air-freight', 'ocean-freight', 'rail-freight', 'multimodal-logistics', 'courier-delivery'])->get();

    expect($services)->toHaveCount(6);

    foreach ($services as $service) {
        expect($service->faqs)->toHaveCount(6);

        foreach (['en', 'ru', 'uz'] as $locale) {
            expect(mb_strlen($service->translate('seo_title', $locale)))->toBeLessThanOrEqual(70)
                ->and(mb_strlen($service->translate('seo_description', $locale)))->toBeLessThanOrEqual(200);

            if ($service->is($air) && $locale === 'ru') {
                continue;
            }

            $body = $service->translate('overview_body', $locale);

            expect(mb_strlen($body))->toBeLessThanOrEqual(12000)
                ->and(count(preg_split('/\s+/u', $body)))->toBeGreaterThanOrEqual(800)
                ->and($body)->toContain("\n\n## ");
        }

        $this->get(route('solutions.show', $service))->assertOk()->assertSee('<h3', false)->assertSeeText($service->faqs[0]['question']['ru']);
    }

    expect($air->refresh()->translate('overview_body', 'ru'))->toBe('Свой текст')
        ->and($road->refresh()->isReviewed())->toBeFalse();
});

test('gives the other pages a title and description for search and keeps the ones the team has written', function () {
    Setting::factory()->create(['key' => 'team_page', 'value' => ['seo_title' => ['ru' => 'Свой заголовок для поиска']]]);

    $this->seed(SeoContentSeeder::class);

    foreach (['about_page' => 'about', 'solutions_page' => 'solutions.index', 'certificates_page' => 'certificates', 'news_page' => 'news.index', 'contacts_page' => 'contacts', 'quote_page' => 'quote'] as $group => $route) {
        foreach (['en', 'ru', 'uz'] as $locale) {
            expect(mb_strlen(Setting::group($group)['seo_title'][$locale]))->toBeLessThanOrEqual(70)
                ->and(mb_strlen(Setting::group($group)['seo_description'][$locale]))->toBeLessThanOrEqual(200);
        }

        $this->get(route($route))->assertOk()->assertSee('<title>'.e(Setting::group($group)['seo_title']['ru']).'</title>', false);
    }

    expect(Setting::group('team_page')['seo_title'])->toMatchArray([
        'ru' => 'Свой заголовок для поиска',
        'en' => 'EGS Group Team — Logistics and Customs Experts in Tashkent',
    ]);
});

test('adds the pages of the four cargo types once, within the limits of the admin form', function () {
    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    $cargoTypes = Solution::query()->whereIn('slug', ['groupage-cargo', 'dangerous-goods', 'oversized-cargo', 'temperature-controlled-cargo'])->get();

    expect($cargoTypes)->toHaveCount(4);

    $withinLimits = fn (?string $text, int $limit): bool => filled($text) && mb_strlen($text) <= $limit;

    foreach ($cargoTypes as $cargoType) {
        expect($cargoType->show_on_home)->toBeFalse()
            ->and($cargoType->icon)->not->toBeNull()
            ->and($cargoType->faqs)->toHaveCount(6)
            ->and($cargoType->advantages)->toHaveCount(6)
            ->and(count($cargoType->facts))->toBeLessThanOrEqual(6);

        foreach (['en', 'ru', 'uz'] as $locale) {
            foreach (['title' => 100, 'description' => 500, 'summary' => 300, 'intro' => 300, 'transit_time' => 40, 'best_for' => 80, 'overview_heading' => 200, 'overview_body' => 12000, 'advantages_heading' => 120, 'advantages_intro' => 200, 'quote_heading' => 120, 'seo_title' => 70, 'seo_description' => 200] as $attribute => $limit) {
                expect($withinLimits($cargoType->translate($attribute, $locale), $limit))->toBeTrue("{$cargoType->slug}.{$attribute}.{$locale}");
            }

            expect(count(preg_split('/\s+/u', $cargoType->translate('overview_body', $locale))))->toBeGreaterThanOrEqual(800);

            foreach ($cargoType->facts as $fact) {
                expect($withinLimits($fact['label'][$locale], 40) && $withinLimits($fact['value'][$locale], 60))->toBeTrue("{$cargoType->slug} fact {$locale}");
            }

            foreach ($cargoType->advantages as $card) {
                expect(FeatureIcon::tryFrom($card['icon']))->not->toBeNull()
                    ->and($withinLimits($card['title'][$locale], 60) && $withinLimits($card['text'][$locale], 200))->toBeTrue("{$cargoType->slug} card {$locale}");
            }

            foreach ($cargoType->faqs as $faq) {
                expect($withinLimits($faq['question'][$locale], 200) && $withinLimits($faq['answer'][$locale], 1500))->toBeTrue("{$cargoType->slug} faq {$locale}");
            }
        }

        $this->get(route('solutions.show', $cargoType))->assertOk()->assertSeeText($cargoType->translate('title', 'ru'));
    }
});

test('fills the block about who is responsible for the cargo within the limits of the admin form, and keeps the stages of the team', function () {
    $section = ContentReviewStatus::tabSection(ManageSolutionsPage::getSlug(), 'Как мы работаем');
    ContentReview::markSection($section, true);

    $this->seed(SeoContentSeeder::class);

    $content = Setting::group('solutions_page');
    $withinLimits = fn (?string $text, int $limit): bool => filled($text) && mb_strlen($text) <= $limit;

    expect($content['responsibility'])->toHaveCount(8)
        ->and(ContentReview::isSectionReady($section))->toBeFalse();

    foreach (['en', 'ru', 'uz'] as $locale) {
        expect($withinLimits($content['responsibility_text'][$locale], 500))->toBeTrue("text {$locale}");

        foreach ($content['responsibility'] as $stage) {
            expect($withinLimits($stage['stage'][$locale], 60)
                && $withinLimits($stage['performer'][$locale], 120)
                && $withinLimits($stage['egs_role'][$locale], 300))->toBeTrue("{$stage['stage']['en']} {$locale}");
        }
    }

    $this->get(route('solutions.index'))->assertOk()->assertSeeText('Если что-то пошло не так');

    Setting::query()->where('key', 'solutions_page')->first()->update(['value' => [
        ...$content,
        'responsibility' => [['stage' => ['ru' => 'Свой этап']]],
    ]]);
    ContentReview::markSection($section, true);

    $this->seed(SeoContentSeeder::class);

    expect(Setting::group('solutions_page')['responsibility'])->toBe([['stage' => ['ru' => 'Свой этап']]])
        ->and(ContentReview::isSectionReady($section))->toBeTrue();
});

test('publishes the three guides once, within the limits of the admin form, with links that open', function () {
    $this->seed([HomePageSeeder::class, SitePagesSeeder::class, NewsSeeder::class]);
    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    $guides = Post::query()->whereIn('slug', ['cargo-transit-times-to-uzbekistan', 'how-freight-cost-to-uzbekistan-is-calculated', 'documents-for-importing-goods-to-uzbekistan'])->get();
    $withinLimits = fn (?string $text, int $limit): bool => filled($text) && mb_strlen($text) <= $limit;

    expect($guides)->toHaveCount(3);

    foreach ($guides as $guide) {
        expect($guide->category->slug)->toBe('guides')
            ->and($guide->is_published)->toBeTrue()
            ->and($guide->isReviewed())->toBeFalse();

        Storage::disk('public')->assertExists($guide->image);

        foreach (['en', 'ru', 'uz'] as $locale) {
            foreach (['title' => 200, 'excerpt' => 300, 'seo_title' => 70, 'seo_description' => 200] as $attribute => $limit) {
                expect($withinLimits($guide->translate($attribute, $locale), $limit))->toBeTrue("{$guide->slug}.{$attribute}.{$locale}");
            }

            $content = $guide->translate('content', $locale);
            preg_match_all('/href="([^"]+)"/', $content, $links);

            expect(count(preg_split('/\s+/u', strip_tags($content))))->toBeGreaterThanOrEqual(400)
                ->and($links[1])->not->toBeEmpty();

            foreach ($links[1] as $link) {
                $prefix = $locale === 'ru' ? '/' : "/{$locale}/";

                expect(str_starts_with($link, $prefix))->toBeTrue("{$guide->slug} {$locale}: {$link}");
                $this->get($link)->assertOk();
            }
        }
    }
});
