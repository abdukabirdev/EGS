<?php

use App\Enums\FeatureIcon;
use App\Filament\Pages\ManageContactsPage;
use App\Filament\Pages\ManageSolutionsPage;
use App\Filament\Resources\Offices\Pages\ListOffices;
use App\Filament\Support\ContentReviewStatus;
use App\Models\ContentReview;
use App\Models\Direction;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\Setting;
use App\Models\ShippingRoute;
use App\Models\Solution;
use App\Models\User;
use Database\Seeders\HomePageSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\SeoContent\Directions\China;
use Database\Seeders\SeoContent\ServicePages;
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
        ->seo_title->toMatchArray(['ru' => 'Грузоперевозки в Ташкенте: международная доставка — EGS Group'])
        ->and(Setting::group('advantages')['heading']['ru'])->toBe('Почему выбирают EGS Group')
        ->and(Setting::group('news')['heading']['en'])->toBe('Latest logistics news and guides');

    $this->get(route('home'))->assertSee('<title>Грузоперевозки в Ташкенте: международная доставка — EGS Group</title>', false);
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
        ->and($customs->translate('title', 'ru'))->toBe('Таможенное оформление грузов в Узбекистане')
        ->and($customs->faqs)->toHaveCount(6);

    $this->get('/page/declaration-delivery')->assertRedirect(url('/solutions/customs-clearance'));
    $this->get(route('solutions.show', $customs))->assertOk()->assertSeeText('Сколько стоит растаможка груза?');
});

test('adds the pages of the shipping directions once, keeping the ones the team has written', function () {
    Direction::factory()->create(['slug' => 'china', 'title' => ['ru' => 'Свой заголовок'], 'sort_order' => 3]);

    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    expect(Direction::query()->orderBy('sort_order')->pluck('slug')->all())
        ->toBe(['china', 'turkey', 'russia', 'europe', 'kazakhstan-central-asia', 'south-korea', 'afghanistan'])
        ->and(Direction::query()->where('slug', 'china')->sole()->translate('title', 'ru'))->toBe('Свой заголовок');

    foreach (Direction::query()->where('slug', '!=', 'china')->get() as $direction) {
        expect($direction->faqs)->toHaveCount(6)
            ->and(mb_strlen($direction->translate('seo_title', 'ru')))->toBeLessThanOrEqual(65)
            ->and(mb_strlen($direction->translate('seo_description', 'ru')))->toBeLessThanOrEqual(160)
            ->and($direction->translate('title', 'uz'))->not->toBeEmpty();

        $this->get(route('directions.show', $direction))->assertOk()->assertSeeText($direction->translate('title', 'ru'));
    }

    $this->get(route('directions.index'))->assertOk()->assertSee('<title>Грузоперевозки из Китая, Турции, России в Узбекистан — EGS Group</title>', false);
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
            expect(mb_strlen($service->translate('seo_title', $locale)))->toBeLessThanOrEqual(65)
                ->and(mb_strlen($service->translate('seo_description', $locale)))->toBeLessThanOrEqual(160);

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
            expect(mb_strlen(Setting::group($group)['seo_title'][$locale]))->toBeLessThanOrEqual(65)
                ->and(mb_strlen(Setting::group($group)['seo_description'][$locale]))->toBeLessThanOrEqual(160);
        }

        $this->get(route($route))->assertOk()->assertSee('<title>'.e(Setting::group($group)['seo_title']['ru']).'</title>', false);
    }

    expect(Setting::group('team_page')['seo_title'])->toMatchArray([
        'ru' => 'Свой заголовок для поиска',
        'en' => 'EGS Group Team — Logistics and Customs Experts in Tashkent',
    ]);
});

test('updates the earlier search titles and the hero slogan, keeping the ones the team has changed', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => [
        'seo_title' => ['ru' => 'Грузоперевозки в Узбекистан и из Узбекистана — EGS Group', 'en' => 'Our own title'],
        'text' => ['ru' => 'No borders, only solutions: авто-, ж/д, авиа- и морские перевозки с таможенным оформлением с 2013 года.'],
    ]]);
    Setting::factory()->create(['key' => 'about_page', 'value' => ['seo_title' => ['ru' => 'О компании EGS Group — логистика и экспедирование в Ташкенте']]]);

    $this->seed(SeoContentSeeder::class);

    expect(Setting::group('hero')['seo_title'])->toMatchArray([
        'ru' => 'Грузоперевозки в Ташкенте: международная доставка — EGS Group',
        'en' => 'Our own title',
    ])
        ->and(Setting::group('hero')['text'])->toMatchArray([
            'ru' => 'Без границ — только решения: авто-, ж/д, авиа- и морские перевозки с таможенным оформлением с 2013 года.',
            'en' => 'No borders, only solutions: road, rail, air and sea freight with customs clearance since 2013.',
        ])
        ->and(Setting::group('about_page')['seo_title']['ru'])->toBe('Логистическая компания в Ташкенте, ТОП-3 Узбекистана — EGS Group')
        ->and(Setting::group('about_page')['seo_description']['ru'])->toContain('ТОП-3');
});

test('adds the customs clearance, the container shipping and the four cargo types once, within the limits of the admin form', function () {
    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    $cargoTypes = Solution::query()->whereIn('slug', ['customs-clearance', 'container-shipping', 'groupage-cargo', 'dangerous-goods', 'oversized-cargo', 'temperature-controlled-cargo'])->get();

    expect($cargoTypes)->toHaveCount(6);

    $withinLimits = fn (?string $text, int $limit): bool => filled($text) && mb_strlen($text) <= $limit;

    foreach ($cargoTypes as $cargoType) {
        expect($cargoType->show_on_home)->toBeFalse()
            ->and($cargoType->icon)->not->toBeNull()
            ->and($cargoType->faqs)->toHaveCount(6)
            ->and($cargoType->advantages)->toHaveCount(6)
            ->and(count($cargoType->facts))->toBeLessThanOrEqual(6);

        foreach (['en', 'ru', 'uz'] as $locale) {
            foreach (['title' => 100, 'description' => 500, 'summary' => 300, 'intro' => 300, 'transit_time' => 40, 'best_for' => 80, 'overview_heading' => 200, 'overview_body' => 12000, 'advantages_heading' => 120, 'advantages_intro' => 200, 'quote_heading' => 120, 'seo_title' => 65, 'seo_description' => 160] as $attribute => $limit) {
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

test('publishes the guides once, within the limits of the admin form, with links that open', function () {
    $this->seed([HomePageSeeder::class, SitePagesSeeder::class, NewsSeeder::class]);
    $this->seed(SeoContentSeeder::class);
    $this->seed(SeoContentSeeder::class);

    $slugs = [
        'cargo-transit-times-to-uzbekistan', 'how-freight-cost-to-uzbekistan-is-calculated', 'documents-for-importing-goods-to-uzbekistan',
        'customs-payments-in-uzbekistan', 'china-cargo-to-uzbekistan', 'product-certification-and-hs-code-uzbekistan', 'export-from-uzbekistan',
        'what-is-multimodal-transport', 'sea-freight-to-landlocked-uzbekistan',
    ];
    $guides = Post::query()->whereIn('slug', $slugs)->get();
    $withinLimits = fn (?string $text, int $limit): bool => filled($text) && mb_strlen($text) <= $limit;

    expect($guides)->toHaveCount(count($slugs));

    foreach ($guides as $guide) {
        expect($guide->category->slug)->toBe('guides')
            ->and($guide->is_published)->toBeTrue()
            ->and($guide->isReviewed())->toBeFalse();

        Storage::disk('public')->assertExists($guide->image);

        foreach (['en', 'ru', 'uz'] as $locale) {
            foreach (['title' => 200, 'excerpt' => 300, 'seo_title' => 65, 'seo_description' => 160] as $attribute => $limit) {
                expect($withinLimits($guide->translate($attribute, $locale), $limit))->toBeTrue("{$guide->slug}.{$attribute}.{$locale}");
            }

            $content = $guide->translate('content', $locale);
            preg_match_all('/href="([^"]+)"/', $content, $links);

            expect(count(preg_split('/\s+/u', strip_tags($content))))->toBeGreaterThanOrEqual(400)
                ->and($links[1])->not->toBeEmpty();

            foreach ($links[1] as $link) {
                // Official sources are linked as they are: the customs service and the legislation database.
                if (str_starts_with($link, 'https://')) {
                    expect(parse_url($link, PHP_URL_HOST))->toBeIn(['lex.uz', 'customs.uz', 'www.customs.uz', 'gov.uz', 'www.gov.uz'], "{$guide->slug} {$locale}: {$link}");

                    continue;
                }

                $prefix = $locale === 'ru' ? '/' : "/{$locale}/";

                expect(str_starts_with($link, $prefix))->toBeTrue("{$guide->slug} {$locale}: {$link}");
                $this->get($link)->assertOk();
            }
        }
    }
});

test('brings the earlier drafts up to date, keeps what the team has changed and asks the team to check again', function () {
    $this->seed(SeoContentSeeder::class);

    $firstDraft = ServicePages::customsClearanceFirstDraft();
    $customs = Solution::query()->where('slug', 'customs-clearance')->sole();
    $customs->update([
        'title' => $firstDraft['title'],
        'overview_body' => [...$firstDraft['overview_body'], 'en' => 'Our own text'],
        'faqs' => $firstDraft['faqs'],
    ]);
    $customs->markReviewed();

    $china = Direction::query()->where('slug', 'china')->sole();
    $china->update(['overview_body' => [...$china->overview_body, 'uz' => str_replace(['Yiwu', 'Doʻstlik yoki'], ['Iu', 'Dostyk yoki'], $china->overview_body['uz'])]]);
    $china->markReviewed();

    $turkey = Direction::query()->where('slug', 'turkey')->sole();
    $turkey->markReviewed();

    $guide = Post::query()->where('slug', 'how-freight-cost-to-uzbekistan-is-calculated')->sole();
    $guide->update(['seo_title' => [...$guide->seo_title, 'en' => 'Freight Cost to Uzbekistan: How the Price Is Calculated — EGS Group', 'ru' => 'Свой заголовок']]);

    $this->seed(SeoContentSeeder::class);

    expect($customs->refresh()->translate('title', 'ru'))->toBe('Таможенное оформление грузов в Узбекистане')
        ->and($customs->translate('overview_body', 'ru'))->toBe(ServicePages::customsClearance()['overview_body']['ru'])
        ->and($customs->translate('overview_body', 'en'))->toBe('Our own text')
        ->and($customs->faqs)->toBe(ServicePages::customsClearance()['faqs'])
        ->and($customs->isReviewed())->toBeFalse()
        ->and($china->refresh()->translate('overview_body', 'uz'))->toBe(China::page()['overview_body']['uz'])
        ->and($china->isReviewed())->toBeFalse()
        ->and($turkey->refresh()->isReviewed())->toBeTrue()
        ->and($guide->refresh()->seo_title)->toMatchArray([
            'en' => 'Freight Cost to Uzbekistan: How It Is Calculated — EGS Group',
            'ru' => 'Свой заголовок',
        ]);
});

test('corrects the design texts of a database seeded before the content audit, keeping the ones the team has changed', function () {
    $this->seed([HomePageSeeder::class, SitePagesSeeder::class, NewsSeeder::class]);

    $china = ShippingRoute::query()->where('origin->en', 'China')->sole();
    $china->update(['transit_time' => ['en' => '7–14 days', 'ru' => '7–14 дней', 'uz' => '7–14 kun']]);
    $europe = ShippingRoute::query()->where('origin->en', 'Europe')->sole();
    $europe->update(['transit_time' => ['en' => '10–16 days', 'ru' => 'Свой срок', 'uz' => '10–16 kun']]);

    $customsFaq = Faq::query()->where('question->en', 'Do you handle customs clearance?')->sole();
    $customsFaq->update(['answer' => [...$customsFaq->answer, 'ru' => 'Да. Наши лицензированные таможенные брокеры оформляют грузы при экспорте, транзите и импорте, заранее рассчитывают пошлины и держат вас в курсе каждого шага.']]);
    $customsFaq->markReviewed();

    $contacts = Setting::query()->where('key', 'contacts_page')->sole();
    $contacts->update(['value' => [...$contacts->value, 'intro' => [...$contacts->value['intro'], 'ru' => 'Вопросы о перевозке или новом маршруте? Свяжитесь с нами напрямую или оставьте заявку — менеджер ответит в течение одного рабочего дня.']]]);
    $contactsSection = ManageContactsPage::getSlug().'.page';
    ContentReview::markSection($contactsSection, true);

    $ocean = Solution::query()->where('slug', 'ocean-freight')->sole();
    $facts = $ocean->facts;
    $facts[1]['value']['ru'] = 'Китай · ОАЭ · Турция';
    $ocean->update(['summary' => [...$ocean->summary, 'ru' => 'FCL- и LCL-перевозки через порты Китая, ОАЭ и Турции с доставкой до вашего склада.'], 'facts' => $facts]);

    $this->seed(SeoContentSeeder::class);

    expect($china->refresh()->transit_time)->toBe(['en' => '10–15 days by truck', 'ru' => '10–15 дней фурой', 'uz' => 'fura bilan 10–15 kun'])
        ->and($europe->refresh()->translate('transit_time', 'ru'))->toBe('Свой срок')
        ->and($europe->translate('transit_time', 'en'))->toBe('12–20 days by truck')
        ->and($customsFaq->refresh()->translate('answer', 'ru'))->toStartWith('Да. Наши специалисты по таможенному оформлению')
        ->and($customsFaq->isReviewed())->toBeFalse()
        ->and(Setting::group('contacts_page')['intro']['ru'])->toContain('в течение 2 рабочих часов')
        ->and(ContentReview::isSectionReady($contactsSection))->toBeFalse()
        ->and($ocean->refresh()->translate('summary', 'ru'))->toContain('Китая, Турции, Грузии, ОАЭ, Ирана и Балтии')
        ->and($ocean->facts[1]['value']['ru'])->toBe('Китай · Турция · Грузия · ОАЭ · Иран · Балтия')
        ->and($ocean->translate('transit_time', 'ru'))->toBe('30–45 дней');

    $this->get(route('about'))->assertOk()->assertDontSeeText('лицензированные')->assertDontSeeText('Северная Америка');
    $this->get(route('solutions.index'))->assertOk()->assertDontSeeText('7–14 дней')->assertSeeText('10–15 дней фурой');
});
