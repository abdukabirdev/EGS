<?php

namespace Database\Seeders;

use App\Filament\Pages\ManageContactsPage;
use App\Filament\Pages\ManageNewsPage;
use App\Filament\Pages\ManageSettingsPage;
use App\Filament\Pages\ManageSiteContent;
use App\Filament\Pages\ManageSolutionsPage;
use App\Filament\Support\ContentReviewStatus;
use App\Models\ContentReview;
use App\Models\Direction;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Models\ShippingRoute;
use App\Models\Solution;
use Database\Seeders\SeoContent\Directions\Afghanistan;
use Database\Seeders\SeoContent\Directions\CentralAsia;
use Database\Seeders\SeoContent\Directions\China;
use Database\Seeders\SeoContent\Directions\Europe;
use Database\Seeders\SeoContent\Directions\Korea;
use Database\Seeders\SeoContent\Directions\Russia;
use Database\Seeders\SeoContent\Directions\Turkey;
use Database\Seeders\SeoContent\Guides\ChinaCargo;
use Database\Seeders\SeoContent\Guides\CustomsPayments;
use Database\Seeders\SeoContent\Guides\ExportFromUzbekistan;
use Database\Seeders\SeoContent\Guides\FreightCost;
use Database\Seeders\SeoContent\Guides\ImportDocuments;
use Database\Seeders\SeoContent\Guides\MultimodalTransport;
use Database\Seeders\SeoContent\Guides\ProductCertification;
use Database\Seeders\SeoContent\Guides\SeaFreightToUzbekistan;
use Database\Seeders\SeoContent\Guides\TransitTimes;
use Database\Seeders\SeoContent\Responsibility;
use Database\Seeders\SeoContent\ServicePages;
use Database\Seeders\SeoContent\Services\AirFreight;
use Database\Seeders\SeoContent\Services\ContainerShipping;
use Database\Seeders\SeoContent\Services\CourierDelivery;
use Database\Seeders\SeoContent\Services\DangerousGoods;
use Database\Seeders\SeoContent\Services\GroupageCargo;
use Database\Seeders\SeoContent\Services\MultimodalLogistics;
use Database\Seeders\SeoContent\Services\OceanFreight;
use Database\Seeders\SeoContent\Services\OversizedCargo;
use Database\Seeders\SeoContent\Services\RailFreight;
use Database\Seeders\SeoContent\Services\RoadFreight;
use Database\Seeders\SeoContent\Services\TemperatureControlledCargo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Drafts of the search-optimised texts (the SEO/GEO plan in plan/SEO-PLAN.md) on top of the approved design content.
 *
 * Safe on a live database: a text is replaced only while it is still the design original (or empty), so whatever the
 * team has already written in the admin panel stays. The team checks every draft in the admin panel and marks it
 * ready there. Run with `php artisan db:seed --class=SeoContentSeeder`.
 */
class SeoContentSeeder extends Seeder
{
    /**
     * How many offices the company has.
     */
    public const int OFFICE_COUNT = 16;

    public function run(): void
    {
        $this->replaceSettingTexts('hero', $this->hero(), $this->tabSection(ManageSiteContent::class, 'Первый экран'));
        $this->replaceSettingTexts('advantages', [
            'heading' => [
                'en' => ['Our case studies', 'Why companies choose EGS Group'],
                'ru' => ['Наши кейсы', 'Почему выбирают EGS Group'],
                'uz' => ['Bizning keyslarimiz', 'Nega EGS Groupni tanlashadi'],
            ],
        ]);
        $this->replaceSettingTexts('news', [
            'heading' => [
                'en' => ['Our mission', 'Latest logistics news and guides'],
                'ru' => ['Наша миссия', 'Новости и статьи о логистике'],
                'uz' => ['Bizning missiyamiz', 'Logistika boʻyicha yangiliklar va maqolalar'],
            ],
        ]);

        $this->replaceSettingTexts('company', $this->headOfficeAddress());
        $this->replaceSettingTexts('directions_page', $this->directionsPage(), $this->tabSection(ManageSolutionsPage::class, 'Направления'));
        $this->replaceSettingTexts('facts_page', $this->factsPage());
        $this->addResponsibilityBlock();

        foreach ($this->pageSearchTexts() as $group => $texts) {
            $this->replaceSettingTexts($group, $texts, match ($group) {
                'solutions_page' => $this->tabSection(ManageSolutionsPage::class, 'Заголовок'),
                'contacts_page' => $this->pageSection(ManageContactsPage::class),
                default => null,
            });
        }

        $this->createSolution(ServicePages::customsClearance());
        $this->reviseDraft(Solution::query()->where('slug', 'customs-clearance')->first(), ServicePages::customsClearance(), ServicePages::customsClearanceFirstDraft());

        foreach ([GroupageCargo::page(), ContainerShipping::page(), DangerousGoods::page(), OversizedCargo::page(), TemperatureControlledCargo::page()] as $cargoType) {
            $this->createSolution($cargoType);
            $this->reviseDraft(Solution::query()->where('slug', $cargoType['slug'])->first(), $cargoType);
        }

        foreach ([RoadFreight::page(), AirFreight::page(), OceanFreight::page(), RailFreight::page(), MultimodalLogistics::page(), CourierDelivery::page()] as $page) {
            $this->expandSolution($page);
        }

        $this->updateHeadOffice();
        $this->addEmptyOffices();

        foreach ([China::page(), Turkey::page(), Russia::page(), Europe::page(), CentralAsia::page(), Korea::page(), Afghanistan::page()] as $direction) {
            $this->createDirection($direction);
            $this->reviseDraft(Direction::query()->where('slug', $direction['slug'])->first(), $direction);
        }

        $guides = [
            TransitTimes::post(), FreightCost::post(), ImportDocuments::post(),
            CustomsPayments::post(), ChinaCargo::post(), ProductCertification::post(), ExportFromUzbekistan::post(),
            MultimodalTransport::post(), SeaFreightToUzbekistan::post(),
        ];

        foreach ($guides as $index => $guide) {
            $this->createGuide($guide, Carbon::parse('2026-12-05 09:00')->addMinutes($index * 10));
            $this->reviseDraft(Post::query()->where('slug', $guide['slug'])->first(), $guide);
        }

        $this->reviseDesignTexts();

        Cache::memo()->forget(Setting::CACHE_KEY);
    }

    /**
     * Bring an earlier draft the seeder has already created up to the current one, text by text (in every language,
     * question, card and fact): a text changes only while it still is the earlier draft — the given previous version
     * or a text that the corrections of the content audit turn into the new one. A record the team has marked as
     * checked goes back to "not checked" when any of its texts changes.
     *
     * @param  array<string, mixed>  $draft
     * @param  array<string, mixed>  $previous
     */
    protected function reviseDraft(?Model $record, array $draft, array $previous = []): void
    {
        if (! $record) {
            return;
        }

        foreach ($draft as $attribute => $value) {
            if (is_array($value)) {
                $record->{$attribute} = $this->revise($record->{$attribute}, $value, $previous[$attribute] ?? null);
            }
        }

        $this->saveRevised($record);
    }

    /**
     * The value with every text that is still the earlier draft replaced by the new draft; the structure of the
     * current value (the questions and cards the team kept, added or removed) stays as it is.
     */
    protected function revise(mixed $current, mixed $draft, mixed $previous = null): mixed
    {
        if (is_array($current) && is_array($draft)) {
            foreach ($current as $key => $value) {
                if (array_key_exists($key, $draft)) {
                    $current[$key] = $this->revise($value, $draft[$key], is_array($previous) ? ($previous[$key] ?? null) : null);
                }
            }

            return $current;
        }

        if (is_string($current) && is_string($draft) && $current !== $draft && ($current === $previous || $this->isEarlierDraft($current, $draft))) {
            return $draft;
        }

        return $current;
    }

    /**
     * Save a record whose texts may have changed; a changed record the team has marked as checked is not checked
     * anymore, so the team reads the new texts.
     */
    protected function saveRevised(Model $record): void
    {
        if (! $record->isDirty()) {
            return;
        }

        if (method_exists($record, 'isReviewed') && $record->isReviewed()) {
            $record->markReviewed(false);
        }

        $record->save();
    }

    /**
     * Give the texts of the design that the content audit corrected (the design seeders now hold the new ones) to a
     * database seeded before, where they are still the design originals.
     */
    protected function reviseDesignTexts(): void
    {
        $texts = $this->designTexts();

        foreach ($texts['solutions'] as $slug => $paths) {
            $this->replaceRecordTexts(Solution::query()->where('slug', $slug)->first(), $paths);
        }

        foreach ($texts['routes'] as $origin => $paths) {
            $this->replaceRecordTexts(ShippingRoute::query()->where('origin->en', $origin)->first(), $paths);
        }

        foreach ($texts['faqs'] as $question => $paths) {
            $this->replaceRecordTexts(Faq::query()->where('question->en', $question)->first(), $paths);
        }

        foreach ($texts['settings'] as $group => $paths) {
            $this->replaceSettingPaths($group, $paths, match ($group) {
                'about' => $this->tabSection(ManageSiteContent::class, 'О компании'),
                'solutions_page' => $this->tabSection(ManageSolutionsPage::class, 'Как мы работаем'),
                'contacts_page' => $this->pageSection(ManageContactsPage::class),
                'news_page' => $this->pageSection(ManageNewsPage::class),
            });
        }
    }

    /**
     * Replace the texts of a record at the given paths (`facts.0.value.ru`) that still are the design original.
     *
     * @param  array<string, array{0: string, 1: string}>  $paths  path => [original, new text]
     */
    protected function replaceRecordTexts(?Model $record, array $paths): void
    {
        if (! $record) {
            return;
        }

        foreach ($paths as $path => [$original, $text]) {
            [$attribute, $key] = explode('.', $path, 2);
            $value = $record->{$attribute} ?? [];

            if (data_get($value, $key) === $original) {
                data_set($value, $key, $text);
                $record->{$attribute} = $value;
            }
        }

        $this->saveRevised($record);
    }

    /**
     * Replace the texts of a settings group at the given paths (`steps.1.text.ru`) that still are the design
     * original; when any changes, the tab of the admin page goes back to "not checked".
     *
     * @param  array<string, array{0: string, 1: string}>  $paths  path => [original, new text]
     */
    protected function replaceSettingPaths(string $group, array $paths, string $section): void
    {
        $setting = Setting::query()->where('key', $group)->first();

        if (! $setting) {
            return;
        }

        $value = $setting->value ?? [];

        foreach ($paths as $path => [$original, $text]) {
            if (data_get($value, $path) === $original) {
                data_set($value, $path, $text);
            }
        }

        if ($value === $setting->value) {
            return;
        }

        $setting->value = $value;
        $setting->save();

        ContentReview::markSection($section, false);
    }

    /**
     * The review key of a tab of a page of texts in the admin panel.
     *
     * @param  class-string<ManageSettingsPage>  $page
     */
    protected function tabSection(string $page, string $tab): string
    {
        return ContentReviewStatus::tabSection($page::getSlug(), $tab);
    }

    /**
     * The review key of a page of texts without tabs (as ManageSettingsPage::pageReviewSection() builds it).
     *
     * @param  class-string<ManageSettingsPage>  $page
     */
    protected function pageSection(string $page): string
    {
        return $page::getSlug().'.page';
    }

    /**
     * Publish a guide once, in the "Guides" category, with one of the seeded photos as its cover until the team
     * uploads its own. A post the team has already created (the same address) is left as it is.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createGuide(array $attributes, Carbon $publishedAt): void
    {
        if (Post::query()->where('slug', $attributes['slug'])->exists()) {
            return;
        }

        $image = "posts/{$attributes['image']}";

        if (! Storage::disk('public')->exists($image)) {
            Storage::disk('public')->put($image, File::get(database_path("seeders/images/{$attributes['image']}")));
        }

        Post::query()->create([
            ...$attributes,
            'image' => $image,
            'post_category_id' => PostCategory::query()->where('slug', PostCategory::GUIDES)->value('id'),
            'is_published' => true,
            'is_featured' => false,
            'published_at' => $publishedAt,
        ]);
    }

    /**
     * Create a new service page once, after the services already in the catalog and outside the home page slider.
     * A service the team has already created (the same address) is left as it is.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createSolution(array $attributes): void
    {
        Solution::query()->firstOrCreate(['slug' => $attributes['slug']], [
            ...$attributes,
            'sort_order' => (int) Solution::query()->max('sort_order') + 1,
            'show_on_home' => false,
            'is_active' => true,
        ]);
    }

    /**
     * Give a service of the design its longer texts: the overview with subheadings, questions and answers, and the
     * title and description for search. Only the texts nobody has changed are replaced, and the questions only while
     * the service has none. A service the team has already marked as checked goes back to "not checked" when its
     * texts change, so the team reads the new ones.
     *
     * @param  array<string, mixed>  $page
     */
    protected function expandSolution(array $page): void
    {
        $solution = Solution::query()->where('slug', $page['slug'])->first();

        if (! $solution) {
            return;
        }

        foreach (Arr::except($page, ['slug', 'faqs']) as $attribute => $locales) {
            $value = $solution->{$attribute} ?? [];

            foreach ($locales as $locale => [$original, $draft]) {
                if ($this->isUnchanged($value[$locale] ?? null, $original) || $this->isEarlierDraft($value[$locale] ?? null, $draft)) {
                    $value[$locale] = $draft;
                }
            }

            $solution->{$attribute} = $value;
        }

        $solution->faqs = blank($solution->faqs) ? $page['faqs'] : $this->revise($solution->faqs, $page['faqs']);

        $this->saveRevised($solution);
    }

    /**
     * Create a direction page once, after the directions already on the website. A direction the team has already
     * created (the same address) is left as it is.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createDirection(array $attributes): void
    {
        Direction::query()->firstOrCreate(['slug' => $attributes['slug']], [
            ...$attributes,
            'sort_order' => (int) Direction::query()->max('sort_order') + 1,
            'is_active' => true,
        ]);
    }

    /**
     * The Tashkent office gets the street of its address and the main phone of the company (the one in the contacts),
     * so search engines and maps see one address and one phone everywhere. Only the unchanged values change.
     */
    protected function updateHeadOffice(): void
    {
        $office = Office::query()->where('city->en', 'Tashkent')->first();

        if (! $office) {
            return;
        }

        $address = $office->address ?? [];

        foreach ($this->officeAddress() as $locale => [$original, $draft]) {
            if ($this->isUnchanged($address[$locale] ?? null, $original)) {
                $address[$locale] = $draft;
            }
        }

        $office->address = $address;

        if (blank($office->phone) || $office->phone === '+998 71 200 08 06') {
            $office->phone = '+998 94 660 26 96';
        }

        $office->save();
    }

    /**
     * The company has 16 offices; the ones not described yet are added empty and hidden from the website, so the team
     * sees them in the admin panel (as not reviewed) and fills them in.
     */
    protected function addEmptyOffices(): void
    {
        $missing = self::OFFICE_COUNT - Office::query()->count();
        $sortOrder = (int) Office::query()->max('sort_order');

        for ($index = 1; $index <= $missing; $index++) {
            Office::query()->create([
                'city' => ['en' => null, 'ru' => null, 'uz' => null],
                'sort_order' => $sortOrder + $index,
                'is_active' => false,
            ]);
        }
    }

    /**
     * The address of the head office in the contacts, with its street. Besides the design original, the earlier
     * draft with the house number 1А is replaced too: the full number is 1А/1.
     *
     * @return array<string, array<string, array{0: list<string>, 1: string}>>
     */
    protected function headOfficeAddress(): array
    {
        return [
            'address' => [
                'en' => [['Uzbekistan, Tashkent, Shaykhantakhur district, Nest One business centre, block E, 5th floor', 'Uzbekistan, Tashkent, Shaykhantakhur district, 1A Botir Zakirov Street, Nest One business centre, block E, 5th floor'], 'Uzbekistan, Tashkent, Shaykhantakhur district, 1A/1 Botir Zakirov Street, Nest One business centre, block E, 5th floor'],
                'ru' => [['Узбекистан, Ташкент, Шайхантаурский район, Б/Ц Nest one, E блок, 5 этаж', 'Узбекистан, Ташкент, Шайхантаурский район, ул. Ботира Закирова, 1А, Б/Ц Nest One, блок E, 5 этаж'], 'Узбекистан, Ташкент, Шайхантаурский район, ул. Ботира Закирова, 1А/1, Б/Ц Nest One, блок E, 5 этаж'],
                'uz' => [['Oʻzbekiston, Toshkent, Shayxontohur tumani, Nest One biznes markazi, E blok, 5-qavat', 'Oʻzbekiston, Toshkent, Shayxontohur tumani, Botir Zokirov koʻchasi, 1A, Nest One biznes markazi, E blok, 5-qavat'], 'Oʻzbekiston, Toshkent, Shayxontohur tumani, Botir Zokirov koʻchasi, 1A/1, Nest One biznes markazi, E blok, 5-qavat'],
            ],
            'office_address' => [
                'en' => [['Tashkent, Shaykhantakhur district, Nest One business centre, block E, 5th floor', 'Tashkent, Shaykhantakhur district, 1A Botir Zakirov Street, Nest One business centre, block E, 5th floor'], 'Tashkent, Shaykhantakhur district, 1A/1 Botir Zakirov Street, Nest One business centre, block E, 5th floor'],
                'ru' => [['Ташкент, Шайхантаурский район, Б/Ц Nest one, E блок, 5 этаж', 'Ташкент, Шайхантаурский район, ул. Ботира Закирова, 1А, Б/Ц Nest One, блок E, 5 этаж'], 'Ташкент, Шайхантаурский район, ул. Ботира Закирова, 1А/1, Б/Ц Nest One, блок E, 5 этаж'],
                'uz' => [['Toshkent, Shayxontohur tumani, Nest One biznes markazi, E blok, 5-qavat', 'Toshkent, Shayxontohur tumani, Botir Zokirov koʻchasi, 1A, Nest One biznes markazi, E blok, 5-qavat'], 'Toshkent, Shayxontohur tumani, Botir Zokirov koʻchasi, 1A/1, Nest One biznes markazi, E blok, 5-qavat'],
            ],
        ];
    }

    /**
     * The address of the Tashkent office in the list of offices, with its street (earlier drafts as in headOfficeAddress()).
     *
     * @return array<string, array{0: list<string>, 1: string}>
     */
    protected function officeAddress(): array
    {
        return [
            'en' => [['Nest One business centre, block E, 5th floor, Shaykhantakhur district, Tashkent, Uzbekistan', '1A Botir Zakirov Street, Nest One business centre, block E, 5th floor, Shaykhantakhur district, Tashkent, Uzbekistan'], '1A/1 Botir Zakirov Street, Nest One business centre, block E, 5th floor, Shaykhantakhur district, Tashkent, Uzbekistan'],
            'ru' => [['Б/Ц Nest One, блок E, 5 этаж, Шайхантаурский район, Ташкент, Узбекистан', 'ул. Ботира Закирова, 1А, Б/Ц Nest One, блок E, 5 этаж, Шайхантаурский район, Ташкент, Узбекистан'], 'ул. Ботира Закирова, 1А/1, Б/Ц Nest One, блок E, 5 этаж, Шайхантаурский район, Ташкент, Узбекистан'],
            'uz' => [['Nest One biznes markazi, E blok, 5-qavat, Shayxontohur tumani, Toshkent, Oʻzbekiston', 'Botir Zokirov koʻchasi, 1A, Nest One biznes markazi, E blok, 5-qavat, Shayxontohur tumani, Toshkent, Oʻzbekiston'], 'Botir Zokirov koʻchasi, 1A/1, Nest One biznes markazi, E blok, 5-qavat, Shayxontohur tumani, Toshkent, Oʻzbekiston'],
        ];
    }

    /**
     * Fill the "Who is responsible for the cargo" block of the solutions catalog: its texts where they are empty and
     * its stages while the list is empty. When anything is added, the tab goes back to "not checked".
     */
    protected function addResponsibilityBlock(): void
    {
        $setting = Setting::query()->firstOrNew(['key' => 'solutions_page']);
        $value = $setting->value ?? [];
        $original = $value;

        foreach (Responsibility::texts() as $key => $locales) {
            foreach ($locales as $locale => $draft) {
                if (blank($value[$key][$locale] ?? null)) {
                    $value[$key][$locale] = $draft;
                }
            }
        }

        if (blank($value['responsibility'] ?? null)) {
            $value['responsibility'] = Responsibility::stages();
        }

        if ($value === $original) {
            return;
        }

        $setting->value = $value;
        $setting->save();

        ContentReview::markSection(ContentReviewStatus::tabSection(ManageSolutionsPage::getSlug(), 'Как мы работаем'), false);
    }

    /**
     * The header of the shipping directions page and the heading of its block on the solutions page.
     *
     * @return array<string, array<string, array{0: string|null, 1: string}>>
     */
    protected function directionsPage(): array
    {
        return [
            'title' => [
                'en' => [null, 'Shipping directions'],
                'ru' => [null, 'Направления перевозок'],
                'uz' => [null, 'Yuk tashish yoʻnalishlari'],
            ],
            'intro' => [
                'en' => [null, 'Freight between Uzbekistan and China, Turkey, Russia, Europe, Korea and Central Asia: routes, transit times, documents and customs clearance for each country.'],
                'ru' => [null, 'Грузоперевозки между Узбекистаном и Китаем, Турцией, Россией, Европой, Кореей и Центральной Азией: маршруты, сроки, документы и растаможка по каждой стране.'],
                'uz' => [null, 'Oʻzbekiston va Xitoy, Turkiya, Rossiya, Yevropa, Koreya hamda Markaziy Osiyo oʻrtasida yuk tashish: har bir mamlakat boʻyicha yoʻnalishlar, muddatlar, hujjatlar va bojxona.'],
            ],
            'seo_title' => [
                'en' => ['Freight to Uzbekistan from China, Turkey, Russia, Europe — EGS Group', 'Freight to Uzbekistan from China, Turkey, Russia — EGS Group'],
                'ru' => ['Грузоперевозки из Китая, Турции, России, Европы в Узбекистан — EGS Group', 'Грузоперевозки из Китая, Турции, России в Узбекистан — EGS Group'],
                'uz' => ['Xitoy, Turkiya, Rossiya, Yevropadan Oʻzbekistonga yuk tashish — EGS Group', 'Xitoy, Turkiya, Rossiyadan Oʻzbekistonga yuk tashish — EGS Group'],
            ],
            'seo_description' => [
                'en' => [null, 'EGS Group ships cargo between Uzbekistan and China, Turkey, Russia, Europe, South Korea and Central Asia by road, rail, air and sea, with customs clearance.'],
                'ru' => [null, 'EGS Group доставляет грузы между Узбекистаном и Китаем, Турцией, Россией, Европой, Южной Кореей и Центральной Азией: авто, ж/д, авиа, море и растаможка.'],
                'uz' => ['EGS Group Oʻzbekiston va Xitoy, Turkiya, Rossiya, Yevropa, Janubiy Koreya hamda Markaziy Osiyo oʻrtasida yuk tashiydi: avto, temir yoʻl, havo, dengiz va bojxona.', 'EGS Group Oʻzbekiston va Xitoy, Turkiya, Rossiya, Yevropa, Koreya hamda Markaziy Osiyo oʻrtasida yuk tashiydi: avto, temir yoʻl, havo, dengiz va bojxona.'],
            ],
            'list_heading' => [
                'en' => [null, 'Freight by country'],
                'ru' => [null, 'Перевозки по странам'],
                'uz' => [null, 'Mamlakatlar boʻyicha yuk tashish'],
            ],
        ];
    }

    /**
     * The title and description for search of the other pages, with the keywords and the place (Tashkent,
     * Uzbekistan) instead of the bare page heading. Only empty fields are filled, and the fields that still hold the
     * earlier draft of a text given as `[earlier draft, new draft]`.
     *
     * @return array<string, array<string, array<string, array{0: string|null, 1: string}>>>
     */
    protected function pageSearchTexts(): array
    {
        $texts = [
            'about_page' => [
                'seo_title' => [
                    'en' => ['About EGS Group — Freight Forwarder in Tashkent, Uzbekistan', 'Logistics Company in Tashkent, Top 3 in Uzbekistan — EGS Group'],
                    'ru' => ['О компании EGS Group — логистика и экспедирование в Ташкенте', 'Логистическая компания в Ташкенте, ТОП-3 Узбекистана — EGS Group'],
                    'uz' => ['EGS Group haqida — Toshkentdagi logistika kompaniyasi', 'Toshkentdagi logistika kompaniyasi, Oʻzbekiston TOP-3 — EGS Group'],
                ],
                'seo_description' => [
                    'en' => ['EGS Group is a Tashkent freight forwarder founded in 2013: international road, rail, air and sea shipping, customs clearance, offices in Uzbekistan and abroad.', 'EGS Group: since 2013 one of the top 3 logistics companies in Uzbekistan, 100,000+ clients, road, rail, air and sea freight, customs, offices in 5 countries.'],
                    'ru' => ['EGS Group — экспедитор из Ташкента с 2013 года: международные грузоперевозки авто, ж/д, авиа и морем, таможенное оформление, офисы в Узбекистане и за рубежом.', 'EGS Group с 2013 года — в ТОП-3 логистических компаний Узбекистана, более 100 000 клиентов: перевозки авто, ж/д, авиа и морем, растаможка, офисы в 5 странах.'],
                    'uz' => ['EGS Group — 2013-yildan beri Toshkentdagi ekspeditor: avto, temir yoʻl, havo va dengiz orqali xalqaro yuk tashish, bojxona, Oʻzbekiston va xorijdagi ofislar.', 'EGS Group 2013-yildan beri Oʻzbekistonning TOP-3 logistika kompaniyasi, 100 000 dan ortiq mijoz: avto, temir yoʻl, havo va dengiz, bojxona, 5 davlatda ofislar.'],
                ],
            ],
            'solutions_page' => [
                'seo_title' => [
                    'en' => 'Freight Services to and from Uzbekistan — EGS Group',
                    'ru' => 'Услуги грузоперевозок в Узбекистан и из Узбекистана — EGS Group',
                    'uz' => 'Oʻzbekistonga va Oʻzbekistondan yuk tashish — EGS Group',
                ],
                'seo_description' => [
                    'en' => 'Road, rail, air, sea, multimodal and courier shipping with customs clearance in Tashkent. Get a freight quote for your cargo within 2 working hours.',
                    'ru' => 'Автомобильные, железнодорожные, авиа-, морские, мультимодальные и курьерские перевозки, таможенное оформление в Ташкенте. Расчёт стоимости за 2 рабочих часа.',
                    'uz' => 'Avtomobil, temir yoʻl, havo, dengiz, multimodal va kuryerlik tashuvlari hamda Toshkentda bojxona rasmiylashtiruvi. Narxni 2 ish soatida hisoblaymiz.',
                ],
            ],
            'team_page' => [
                'seo_title' => [
                    'en' => 'EGS Group Team — Logistics and Customs Experts in Tashkent',
                    'ru' => 'Команда EGS Group — логисты и таможенные брокеры в Ташкенте',
                    'uz' => 'EGS Group jamoasi — Toshkentdagi logistlar va brokerlar',
                ],
                'seo_description' => [
                    'en' => 'Meet the logistics managers and customs brokers of EGS Group who plan, follow and clear your cargo in Uzbekistan and abroad.',
                    'ru' => 'Логисты, менеджеры и таможенные брокеры EGS Group: люди, которые планируют, сопровождают и оформляют ваши грузы в Узбекистане и за рубежом.',
                    'uz' => 'EGS Group logistlari, menejerlari va bojxona brokerlari: yuklaringizni Oʻzbekistonda va xorijda rejalashtiradigan, kuzatadigan va rasmiylashtiradigan jamoa.',
                ],
            ],
            'certificates_page' => [
                'seo_title' => [
                    'en' => 'EGS Group Certificates and Licences — Logistics in Tashkent',
                    'ru' => 'Сертификаты и лицензии EGS Group — логистика в Ташкенте',
                    'uz' => 'EGS Group sertifikatlari va litsenziyalari — Toshkent',
                ],
                'seo_description' => [
                    'en' => 'Certificates and licences of the Tashkent logistics company EGS Group: the documents behind our freight forwarding and customs services.',
                    'ru' => 'Сертификаты и лицензии логистической компании EGS Group из Ташкента: документы, которые подтверждают наши услуги по перевозке и таможенному оформлению.',
                    'uz' => 'Toshkentdagi EGS Group logistika kompaniyasining sertifikatlari va litsenziyalari: yuk tashish va bojxona xizmatlarimizni tasdiqlovchi hujjatlar.',
                ],
            ],
            'news_page' => [
                'seo_title' => [
                    'en' => 'Logistics News and Shipping Guides for Uzbekistan — EGS Group',
                    'ru' => 'Новости логистики и гайды по перевозкам в Узбекистан — EGS Group',
                    'uz' => 'Logistika yangiliklari va qoʻllanmalar — EGS Group',
                ],
                'seo_description' => [
                    'en' => 'EGS Group news, route and border updates, customs rules and practical guides to shipping cargo to and from Uzbekistan.',
                    'ru' => 'Новости EGS Group, изменения на маршрутах и границах, таможенные правила и практические гайды по доставке грузов в Узбекистан и из Узбекистана.',
                    'uz' => 'EGS Group yangiliklari, yoʻnalish va chegaralardagi oʻzgarishlar, bojxona qoidalari va Oʻzbekistonga yuk tashish boʻyicha amaliy qoʻllanmalar.',
                ],
            ],
            'contacts_page' => [
                'seo_title' => [
                    'en' => 'Contact EGS Group — Tashkent Office, +998 94 660 26 96',
                    'ru' => 'Контакты EGS Group — офис в Ташкенте, +998 94 660 26 96',
                    'uz' => 'EGS Group kontaktlari — Toshkentdagi ofis, +998 94 660 26 96',
                ],
                'seo_description' => [
                    'en' => 'EGS Group head office in Tashkent: 1A/1 Botir Zakirov Street, Nest One business centre. Phone +998 94 660 26 96, offices in Istanbul, Moscow, Vilnius and Seoul.',
                    'ru' => 'Головной офис EGS Group в Ташкенте: ул. Ботира Закирова, 1А/1, БЦ Nest One. Телефон +998 94 660 26 96, офисы в Стамбуле, Москве, Вильнюсе и Сеуле.',
                    'uz' => 'EGS Group bosh ofisi Toshkentda: Botir Zokirov koʻchasi, 1A/1, Nest One biznes markazi. Tel. +998 94 660 26 96, Istanbul, Moskva, Vilnyus va Seuldagi ofislar.',
                ],
            ],
            'quote_page' => [
                'seo_title' => [
                    'en' => 'Get a Freight Quote to or from Uzbekistan — EGS Group',
                    'ru' => 'Рассчитать стоимость грузоперевозки в Узбекистан — EGS Group',
                    'uz' => 'Oʻzbekistonga yuk tashish narxini hisoblash — EGS Group',
                ],
                'seo_description' => [
                    'en' => 'Request a shipping quote to or from Uzbekistan by road, rail, air or sea. An EGS Group manager replies with a fixed price within 2 working hours.',
                    'ru' => 'Заявка на расчёт доставки груза в Узбекистан и из Узбекистана: авто, ж/д, авиа, море. Менеджер EGS Group ответит фиксированной ценой в течение 2 рабочих часов.',
                    'uz' => 'Oʻzbekistonga va Oʻzbekistondan avto, temir yoʻl, havo yoki dengiz orqali yuk tashish narxiga soʻrov. Menejer 2 ish soati ichida qatʼiy narx bilan javob beradi.',
                ],
            ],
        ];

        return array_map(
            fn (array $fields): array => array_map(fn (array $locales): array => array_map(fn (string|array $draft): array => is_array($draft) ? $draft : [null, $draft], $locales), $fields),
            $texts,
        );
    }

    /**
     * The header of the "facts and company details" page and its title and description for search.
     *
     * @return array<string, array<string, array{0: null, 1: string}>>
     */
    protected function factsPage(): array
    {
        return [
            'title' => [
                'en' => [null, 'EGS Group: facts and company details'],
                'ru' => [null, 'EGS Group: факты и реквизиты'],
                'uz' => [null, 'EGS Group: faktlar va rekvizitlar'],
            ],
            'intro' => [
                'en' => [null, 'Key facts about EGS Group in one place: legal name, company details, the head office in Tashkent, offices, services and shipping directions.'],
                'ru' => [null, 'Основные сведения о EGS Group в одном месте: юридическое название, реквизиты, головной офис в Ташкенте, офисы, услуги и направления перевозок.'],
                'uz' => [null, 'EGS Group haqidagi asosiy maʼlumotlar bir joyda: yuridik nomi, rekvizitlar, Toshkentdagi bosh ofis, ofislar, xizmatlar va yuk tashish yoʻnalishlari.'],
            ],
            'seo_title' => [
                'en' => [null, 'EGS Group: Company Facts, Details and Offices in Tashkent'],
                'ru' => [null, 'EGS Group: факты, реквизиты и офисы в Ташкенте'],
                'uz' => [null, 'EGS Group: faktlar, rekvizitlar va Toshkentdagi ofislar'],
            ],
            'seo_description' => [
                'en' => [null, 'Legal name, year founded, company details, head office in Tashkent, offices, services and shipping directions of the logistics company EGS Group.'],
                'ru' => [null, 'Юридическое название, год основания и реквизиты, головной офис в Ташкенте, офисы, услуги и направления логистической компании EGS Group.'],
                'uz' => [null, 'EGS Group logistika kompaniyasining yuridik nomi, tashkil topgan yili, rekvizitlari, Toshkentdagi bosh ofisi, ofislari, xizmatlari va yoʻnalishlari.'],
            ],
        ];
    }

    /**
     * The home page hero: a heading people search for instead of the company name (the logo below it carries the
     * brand), the slogan, translated, with the services in the language of the page, and the title and description for search.
     *
     * @return array<string, array<string, array{0: string|null, 1: string}>>
     */
    protected function hero(): array
    {
        return [
            'title' => [
                'en' => ['EASTLINE GENERAL SERVICES GROUP', 'International freight to and from Uzbekistan'],
                'ru' => ['EASTLINE GENERAL SERVICES GROUP', 'Международные грузоперевозки в Узбекистан и из Узбекистана'],
                'uz' => ['EASTLINE GENERAL SERVICES GROUP', 'Oʻzbekistonga va Oʻzbekistondan xalqaro yuk tashish'],
            ],
            'text' => [
                'en' => ['No Borders Only Solutions', 'No borders, only solutions: road, rail, air and sea freight with customs clearance since 2013.'],
                'ru' => [['No Borders Only Solutions', 'No borders, only solutions: авто-, ж/д, авиа- и морские перевозки с таможенным оформлением с 2013 года.'], 'Без границ — только решения: авто-, ж/д, авиа- и морские перевозки с таможенным оформлением с 2013 года.'],
                'uz' => [['No Borders Only Solutions', 'No borders, only solutions: 2013-yildan beri avtomobil, temir yoʻl, havo va dengiz orqali yuk tashish hamda bojxona rasmiylashtiruvi.'], 'Chegarasiz — faqat yechimlar: 2013-yildan beri avtomobil, temir yoʻl, havo va dengiz orqali yuk tashish hamda bojxona rasmiylashtiruvi.'],
            ],
            'seo_title' => [
                'en' => ['International Freight Forwarding in Uzbekistan — EGS Group', 'Freight Forwarding in Tashkent, Uzbekistan — EGS Group'],
                'ru' => ['Грузоперевозки в Узбекистан и из Узбекистана — EGS Group', 'Грузоперевозки в Ташкенте: международная доставка — EGS Group'],
                'uz' => ['Oʻzbekistonda xalqaro yuk tashish — EGS Group', 'Toshkentda yuk tashish: xalqaro yetkazib berish — EGS Group'],
            ],
            'seo_description' => [
                'en' => [['EGS Group is a Tashkent freight forwarder since 2013: road, rail, air, sea and multimodal shipping between Uzbekistan, the CIS, China, Turkey and Europe, with customs clearance.', 'Tashkent freight forwarder since 2013: road, rail, air and sea freight between Uzbekistan and China, Turkey, Russia, Europe and Korea, with customs clearance.'], 'EGS Group is a top-3 freight forwarder in Uzbekistan, in Tashkent since 2013: road, rail, air and sea freight from China, Turkey, Russia, Europe and Korea.'],
                'ru' => [['EGS Group — экспедитор из Ташкента с 2013 года: авто-, ж/д, авиа-, морские и мультимодальные перевозки между Узбекистаном, СНГ, Китаем, Турцией и Европой. Таможенное оформление.', 'EGS Group — экспедитор из Ташкента с 2013 года: авто, ж/д, авиа и море между Узбекистаном и Китаем, Турцией, Россией, Европой и Кореей. Растаможка.'], 'EGS Group — логистическая компания из Ташкента в ТОП-3 Узбекистана: авто, ж/д, авиа и море из Китая, Турции, России, Европы и Кореи, растаможка. С 2013 года.'],
                'uz' => [['EGS Group — 2013-yildan beri Toshkentdagi ekspeditor: Oʻzbekiston, MDH, Xitoy, Turkiya va Yevropa boʻylab avto, temir yoʻl, havo va dengiz yuk tashish, bojxona.', 'EGS Group — 2013-yildan beri Toshkentdagi ekspeditor: Xitoy, Turkiya, Rossiya, Yevropa va Koreyadan avto, temir yoʻl, havo va dengiz yuk tashish, bojxona.'], 'EGS Group — Oʻzbekistonning TOP-3 logistika kompaniyasi, 2013-yildan Toshkentda: Xitoy, Turkiya, Rossiya, Yevropa va Koreyadan avto, temir yoʻl, havo va dengiz.'],
            ],
        ];
    }

    /**
     * Replace the texts of a settings group that are still the design original, an earlier draft (or empty) with the
     * new drafts. When a text the team may have checked changes, the given tab of the admin page goes back to "not
     * checked".
     *
     * @param  array<string, array<string, array{0: string|list<string>|null, 1: string}>>  $changes  key => locale => [original, draft]
     */
    protected function replaceSettingTexts(string $group, array $changes, ?string $section = null): void
    {
        $setting = Setting::query()->firstOrNew(['key' => $group]);
        $value = $setting->value ?? [];
        $before = $value;

        foreach ($changes as $key => $locales) {
            foreach ($locales as $locale => [$original, $draft]) {
                $current = $value[$key][$locale] ?? null;

                if ($this->isUnchanged($current, $original) || $this->isEarlierDraft($current, $draft)) {
                    $value[$key][$locale] = $draft;
                }
            }
        }

        $setting->value = $value;
        $setting->save();

        if ($section !== null && $value !== $before) {
            ContentReview::markSection($section, false);
        }
    }

    /**
     * The texts of the design that the content audit of 2026-12-05 corrected, for a database seeded before: one transit
     * time per route (as in the guide on transit times), a quote within 2 working hours, the ports of sea freight, the
     * countries the company works with and no claim of a customs broker licence. The design seeders hold the new texts.
     *
     * @return array{solutions: array<string, array<string, array{0: string, 1: string}>>, settings: array<string, array<string, array{0: string, 1: string}>>, routes: array<string, array<string, array{0: string, 1: string}>>, faqs: array<string, array<string, array{0: string, 1: string}>>}
     */
    protected function designTexts(): array
    {
        return [
            'solutions' => [
                'road-freight' => [
                    'transit_time.en' => ['5–14 days', '1–20 days'],
                    'transit_time.ru' => ['5–14 дней', '1–20 дней'],
                    'transit_time.uz' => ['5–14 kun', '1–20 kun'],
                    'facts.0.value.en' => ['5–14 days', '1–20 days'],
                    'facts.0.value.ru' => ['5–14 дней', '1–20 дней'],
                    'facts.0.value.uz' => ['5–14 kun', '1–20 kun'],
                    'quote_heading.en' => ['Get a road freight quote within 2 hours.', 'Get a road freight quote within 2 working hours.'],
                    'quote_heading.ru' => ['Расчёт автоперевозки за 2 часа.', 'Расчёт автоперевозки за 2 рабочих часа.'],
                    'quote_heading.uz' => ['Avtomobil tashuvi narxini 2 soatda oling.', 'Avtomobil tashuvi narxini 2 ish soatida oling.'],
                ],
                'ocean-freight' => [
                    'transit_time.en' => ['25–45 days', '30–45 days'],
                    'transit_time.ru' => ['25–45 дней', '30–45 дней'],
                    'transit_time.uz' => ['25–45 kun', '30–45 kun'],
                    'facts.0.value.en' => ['25–45 days', '30–45 days'],
                    'facts.0.value.ru' => ['25–45 дней', '30–45 дней'],
                    'facts.0.value.uz' => ['25–45 kun', '30–45 kun'],
                    'summary.en' => ['FCL and LCL shipping via ports in China, the UAE and Turkey, with inland delivery to your warehouse.', 'FCL and LCL shipping via ports in China, Turkey, Georgia, the UAE, Iran and the Baltics, with inland delivery to your warehouse.'],
                    'summary.ru' => ['FCL- и LCL-перевозки через порты Китая, ОАЭ и Турции с доставкой до вашего склада.', 'FCL- и LCL-перевозки через порты Китая, Турции, Грузии, ОАЭ, Ирана и Балтии с доставкой до вашего склада.'],
                    'summary.uz' => ['Xitoy, BAA va Turkiya portlari orqali FCL va LCL tashuvlari, omboringizgacha yetkazish bilan.', 'Xitoy, Turkiya, Gruziya, BAA, Eron va Boltiqboʻyi portlari orqali FCL va LCL tashuvlari, omboringizgacha yetkazish bilan.'],
                    'intro.en' => ['FCL and LCL sea freight through the ports of China, the UAE and Turkey — with inland delivery to your warehouse.', 'FCL and LCL sea freight through the ports of China, Turkey, Georgia, the UAE, Iran and the Baltics — with inland delivery to your warehouse.'],
                    'intro.ru' => ['Морские перевозки FCL и LCL через порты Китая, ОАЭ и Турции — с доставкой до вашего склада.', 'Морские перевозки FCL и LCL через порты Китая, Турции, Грузии, ОАЭ, Ирана и Балтии — с доставкой до вашего склада.'],
                    'intro.uz' => ['Xitoy, BAA va Turkiya portlari orqali FCL va LCL dengiz tashuvi — omboringizgacha yetkazish bilan.', 'Xitoy, Turkiya, Gruziya, BAA, Eron va Boltiqboʻyi portlari orqali FCL va LCL dengiz tashuvi — omboringizgacha yetkazish bilan.'],
                    'facts.1.value.en' => ['China · UAE · Turkey', 'China · Turkey · Georgia · UAE · Iran · Baltics'],
                    'facts.1.value.ru' => ['Китай · ОАЭ · Турция', 'Китай · Турция · Грузия · ОАЭ · Иран · Балтия'],
                    'facts.1.value.uz' => ['Xitoy · BAA · Turkiya', 'Xitoy · Turkiya · Gruziya · BAA · Eron · Boltiqboʻyi'],
                    'quote_heading.en' => ['Get a sea freight quote within 2 hours.', 'Get a sea freight quote within 2 working hours.'],
                    'quote_heading.ru' => ['Расчёт морской перевозки за 2 часа.', 'Расчёт морской перевозки за 2 рабочих часа.'],
                    'quote_heading.uz' => ['Dengiz tashuvi narxini 2 soatda oling.', 'Dengiz tashuvi narxini 2 ish soatida oling.'],
                ],
                'rail-freight' => [
                    'transit_time.en' => ['12–20 days', '10–16 days from Russia, 15–25 from China'],
                    'transit_time.ru' => ['12–20 дней', '10–16 дней из России, 15–25 из Китая'],
                    'transit_time.uz' => ['12–20 kun', 'Rossiyadan 10–16, Xitoydan 15–25 kun'],
                    'facts.0.value.en' => ['12–20 days', '10–16 days from Russia, 15–25 from China'],
                    'facts.0.value.ru' => ['12–20 дней', '10–16 дней из России, 15–25 из Китая'],
                    'facts.0.value.uz' => ['12–20 kun', 'Rossiyadan 10–16, Xitoydan 15–25 kun'],
                    'quote_heading.en' => ['Get a rail freight quote within 2 hours.', 'Get a rail freight quote within 2 working hours.'],
                    'quote_heading.ru' => ['Расчёт ж/д перевозки за 2 часа.', 'Расчёт ж/д перевозки за 2 рабочих часа.'],
                    'quote_heading.uz' => ['Temir yoʻl tashuvi narxini 2 soatda oling.', 'Temir yoʻl tashuvi narxini 2 ish soatida oling.'],
                ],
                'multimodal-logistics' => [
                    'transit_time.en' => ['7–30 days', '12–45 days'],
                    'transit_time.ru' => ['7–30 дней', '12–45 дней'],
                    'transit_time.uz' => ['7–30 kun', '12–45 kun'],
                    'facts.0.value.en' => ['7–30 days', '12–45 days'],
                    'facts.0.value.ru' => ['7–30 дней', '12–45 дней'],
                    'facts.0.value.uz' => ['7–30 kun', '12–45 kun'],
                    'quote_heading.en' => ['Multimodal quote in 2 hours.', 'Multimodal quote in 2 working hours.'],
                    'quote_heading.ru' => ['Расчёт мультимодальной перевозки за 2 часа.', 'Расчёт мультимодальной перевозки за 2 рабочих часа.'],
                    'quote_heading.uz' => ['Multimodal tashish hisobi 2 soatda.', 'Multimodal tashish hisobi 2 ish soatida.'],
                ],
                'air-freight' => [
                    'quote_heading.en' => ['Get an air freight quote within 2 hours.', 'Get an air freight quote within 2 working hours.'],
                    'quote_heading.ru' => ['Расчёт авиаперевозки за 2 часа.', 'Расчёт авиаперевозки за 2 рабочих часа.'],
                    'quote_heading.uz' => ['Havo tashuvi narxini 2 soatda oling.', 'Havo tashuvi narxini 2 ish soatida oling.'],
                ],
                'courier-delivery' => [
                    'quote_heading.en' => ['Get a courier delivery quote within 2 hours.', 'Get a courier delivery quote within 2 working hours.'],
                    'quote_heading.ru' => ['Расчёт курьерской доставки за 2 часа.', 'Расчёт курьерской доставки за 2 рабочих часа.'],
                    'quote_heading.uz' => ['Kuryerlik yetkazish narxini 2 soatda oling.', 'Kuryerlik yetkazish narxini 2 ish soatida oling.'],
                ],
            ],
            'settings' => [
                'about' => [
                    'body.en' => ['We organise road, rail, air, container and multimodal transport. We work across the CIS, Europe, China, Southeast Asia, Turkey and other regions of the world. We consolidate cargo and move equipment as well as temperature-controlled, regulated and special cargo.', 'We organise road, rail, air, container and multimodal transport. We work with China, Turkey, Russia, Europe, South Korea and Central Asia. We consolidate cargo and move equipment as well as temperature-controlled, regulated and special cargo.'],
                    'body.ru' => ["Мы организуем автомобильные, железнодорожные, авиационные,\nконтейнерные и мультимодальные перевозки.\nРаботаем по направлениям СНГ, Европа, Китай, Юго-Восточная\nАзия, Турция и другие регионы мира.\nОрганизуем консолидацию грузов, перевозку оборудования,\nтемпературных, режимных и специальных грузов.", "Мы организуем автомобильные, железнодорожные, авиационные,\nконтейнерные и мультимодальные перевозки.\nРаботаем по направлениям Китай, Турция, Россия, Европа,\nЮжная Корея и Центральная Азия.\nОрганизуем консолидацию грузов, перевозку оборудования,\nтемпературных, режимных и специальных грузов."],
                    'body.uz' => ['Avtomobil, temir yoʻl, havo, konteyner va multimodal tashishlarni tashkil qilamiz. MDH, Yevropa, Xitoy, Janubi-Sharqiy Osiyo, Turkiya va dunyoning boshqa mintaqalari yoʻnalishlarida ishlaymiz. Yuklarni konsolidatsiya qilamiz, uskunalar, harorat rejimidagi, maxsus rejimli va maxsus yuklarni tashiymiz.', 'Avtomobil, temir yoʻl, havo, konteyner va multimodal tashishlarni tashkil qilamiz. Xitoy, Turkiya, Rossiya, Yevropa, Janubiy Koreya va Markaziy Osiyo yoʻnalishlarida ishlaymiz. Yuklarni konsolidatsiya qilamiz, uskunalar, harorat rejimidagi, maxsus rejimli va maxsus yuklarni tashiymiz.'],
                ],
                'contacts_page' => [
                    'intro.en' => ['Questions about a shipment or a new route? Reach us directly or leave a request — a manager will contact you within one business day.', 'Questions about a shipment or a new route? Call or write to us: we answer questions within one business day and send a price quote within 2 working hours.'],
                    'intro.ru' => ['Вопросы о перевозке или новом маршруте? Свяжитесь с нами напрямую или оставьте заявку — менеджер ответит в течение одного рабочего дня.', 'Вопросы о перевозке или новом маршруте? Позвоните или напишите нам: на вопросы отвечаем в течение одного рабочего дня, а расчёт стоимости присылаем в течение 2 рабочих часов.'],
                    'intro.uz' => ['Yuk yoki yangi yoʻnalish boʻyicha savollar bormi? Biz bilan toʻgʻridan-toʻgʻri bogʻlaning yoki soʻrov qoldiring — menejer bir ish kuni ichida javob beradi.', 'Yuk yoki yangi yoʻnalish boʻyicha savollar bormi? Qoʻngʻiroq qiling yoki yozing: savollarga bir ish kuni ichida javob beramiz, narx hisob-kitobini esa 2 ish soati ichida yuboramiz.'],
                    'quote_text.en' => ['Use the quote form — you get a fixed price within 2 hours.', 'Use the quote form — you get a fixed price within 2 working hours.'],
                    'quote_text.ru' => ['Заполните форму расчёта — фиксированная цена придёт в течение 2 часов.', 'Заполните форму расчёта — фиксированная цена придёт в течение 2 рабочих часов.'],
                    'quote_text.uz' => ['Hisoblash formasidan foydalaning — qatʼiy narxni 2 soat ichida olasiz.', 'Hisoblash formasidan foydalaning — qatʼiy narxni 2 ish soati ichida olasiz.'],
                ],
                'solutions_page' => [
                    'steps.1.text.en' => ['Within 2 hours you receive a price and the best transport option.', 'Within 2 working hours you receive a price and the best transport option.'],
                    'steps.1.text.ru' => ['В течение 2 часов вы получите цену и лучший вариант перевозки.', 'В течение 2 рабочих часов вы получите цену и лучший вариант перевозки.'],
                    'steps.1.text.uz' => ['2 soat ichida narx va eng yaxshi tashish variantini olasiz.', '2 ish soati ichida narx va eng yaxshi tashish variantini olasiz.'],
                ],
                'news_page' => [
                    'cta_heading.en' => ['Get a quote for your route within 2 hours.', 'Get a quote for your route within 2 working hours.'],
                    'cta_heading.ru' => ['Рассчитаем ваш маршрут за 2 часа.', 'Рассчитаем ваш маршрут за 2 рабочих часа.'],
                    'cta_heading.uz' => ['Yoʻnalishingiz narxini 2 soatda hisoblaymiz.', 'Yoʻnalishingiz narxini 2 ish soatida hisoblaymiz.'],
                ],
            ],
            'routes' => [
                'China' => [
                    'transit_time.en' => ['7–14 days', '10–15 days by truck'],
                    'transit_time.ru' => ['7–14 дней', '10–15 дней фурой'],
                    'transit_time.uz' => ['7–14 kun', 'fura bilan 10–15 kun'],
                ],
                'Turkey' => [
                    'transit_time.en' => ['8–12 days', '8–14 days by truck'],
                    'transit_time.ru' => ['8–12 дней', '8–14 дней фурой'],
                    'transit_time.uz' => ['8–12 kun', 'fura bilan 8–14 kun'],
                ],
                'Europe' => [
                    'transit_time.en' => ['10–16 days', '12–20 days by truck'],
                    'transit_time.ru' => ['10–16 дней', '12–20 дней фурой'],
                    'transit_time.uz' => ['10–16 kun', 'fura bilan 12–20 kun'],
                ],
                'Russia and the CIS' => [
                    'transit_time.en' => ['5–10 days', '6–10 days by truck'],
                    'transit_time.ru' => ['5–10 дней', '6–10 дней фурой'],
                    'transit_time.uz' => ['5–10 kun', 'fura bilan 6–10 kun'],
                ],
            ],
            'faqs' => [
                'How do I calculate the cost of shipping?' => [
                    'answer.en' => ['Send us the route, cargo type, weight and dimensions through the quote form or call your manager. We compare carriers and transport modes and come back with a detailed estimate — usually within a few hours on business days.', 'Send us the route, cargo type, weight and dimensions through the quote form or call your manager. We compare carriers and transport modes and come back with a detailed estimate within 2 working hours.'],
                    'answer.ru' => ['Отправьте маршрут, тип груза, вес и габариты через форму расчёта или позвоните менеджеру. Мы сравним перевозчиков и виды транспорта и пришлём подробный расчёт — обычно в течение нескольких часов в рабочие дни.', 'Отправьте маршрут, тип груза, вес и габариты через форму расчёта или позвоните менеджеру. Мы сравним перевозчиков и виды транспорта и пришлём подробный расчёт в течение 2 рабочих часов.'],
                    'answer.uz' => ['Yoʻnalish, yuk turi, ogʻirligi va oʻlchamlarini hisoblash formasi orqali yuboring yoki menejerga qoʻngʻiroq qiling. Biz tashuvchilar va transport turlarini solishtirib, batafsil hisob-kitobni yuboramiz — odatda ish kunlarida bir necha soat ichida.', 'Yoʻnalish, yuk turi, ogʻirligi va oʻlchamlarini hisoblash formasi orqali yuboring yoki menejerga qoʻngʻiroq qiling. Biz tashuvchilar va transport turlarini solishtirib, batafsil hisob-kitobni 2 ish soati ichida yuboramiz.'],
                ],
                'Which countries and routes does EGS Group serve?' => [
                    'answer.en' => ['Our key directions are Russia and the CIS, China, Europe, Turkey, Central, Southeast and South Asia, and North America — to and from Uzbekistan. Besides our head office in Tashkent we have offices in Turkey, Russia, Lithuania and Korea, and we build other routes on request.', 'Our directions are China, Turkey, Russia, Europe, South Korea, Kazakhstan and the rest of Central Asia — to and from Uzbekistan. Besides our head office in Tashkent we have offices in Turkey, Russia, Lithuania and Korea, and we build other routes on request.'],
                    'answer.ru' => ['Наши ключевые направления — Россия и страны СНГ, Китай, Европа, Турция, Центральная, Юго-Восточная и Южная Азия, а также Северная Америка: грузы идут в Узбекистан и из Узбекистана. Кроме головного офиса в Ташкенте, у нас есть офисы в Турции, России, Литве и Корее, а другие маршруты строим по запросу.', 'Наши направления — Китай, Турция, Россия, Европа, Южная Корея, Казахстан и другие страны Центральной Азии: грузы идут в Узбекистан и из Узбекистана. Кроме головного офиса в Ташкенте, у нас есть офисы в Турции, России, Литве и Корее, а другие маршруты строим по запросу.'],
                    'answer.uz' => ['Asosiy yoʻnalishlarimiz — Rossiya va MDH davlatlari, Xitoy, Yevropa, Turkiya, Markaziy, Janubi-Sharqiy va Janubiy Osiyo hamda Shimoliy Amerika: yuklar Oʻzbekistonga va Oʻzbekistondan tashiladi. Toshkentdagi bosh ofisdan tashqari Turkiya, Rossiya, Litva va Koreyada ofislarimiz bor, boshqa yoʻnalishlarni esa soʻrov boʻyicha quramiz.', 'Yoʻnalishlarimiz — Xitoy, Turkiya, Rossiya, Yevropa, Janubiy Koreya, Qozogʻiston va Markaziy Osiyoning boshqa davlatlari: yuklar Oʻzbekistonga va Oʻzbekistondan tashiladi. Toshkentdagi bosh ofisdan tashqari Turkiya, Rossiya, Litva va Koreyada ofislarimiz bor, boshqa yoʻnalishlarni esa soʻrov boʻyicha quramiz.'],
                ],
                'Do you handle customs clearance?' => [
                    'answer.en' => ['Yes. Our licensed customs brokers clear cargo at export, transit and import, calculate duties in advance and keep you informed about every step.', 'Yes. Our customs clearance specialists prepare the documents for export, transit and import, calculate duties and VAT in advance and keep you informed about every step.'],
                    'answer.ru' => ['Да. Наши лицензированные таможенные брокеры оформляют грузы при экспорте, транзите и импорте, заранее рассчитывают пошлины и держат вас в курсе каждого шага.', 'Да. Наши специалисты по таможенному оформлению готовят документы при экспорте, транзите и импорте, заранее рассчитывают пошлины и НДС и держат вас в курсе каждого шага.'],
                    'answer.uz' => ['Ha. Litsenziyaga ega bojxona brokerlarimiz yuklarni eksport, tranzit va importda rasmiylashtiradi, bojlarni oldindan hisoblaydi va har bir qadamdan xabardor qiladi.', 'Ha. Bojxona rasmiylashtiruvi boʻyicha mutaxassislarimiz eksport, tranzit va import hujjatlarini tayyorlaydi, boj va QQSni oldindan hisoblaydi hamda har bir qadamdan xabardor qiladi.'],
                ],
            ],
        ];
    }

    /**
     * The corrections of the drafts after the content audit of 2026-12-05, as [earlier wording => new wording]: one
     * transit time per route everywhere (the guide on transit times is the reference), one reply time for a quote
     * (2 working hours), the ports of sea freight, the Uzbek spelling of place names, and shorter titles and
     * descriptions for search. A text of the database is replaced only when these corrections turn it into the new
     * draft exactly, so a text the team has edited in any other way stays as it is.
     *
     * @return array<string, string>
     */
    protected function corrections(): array
    {
        return [
            // A quote within 2 working hours, as on the quote page.
            'в течение 2 часов' => 'в течение 2 рабочих часов',
            'В течение 2 часов' => 'В течение 2 рабочих часов',
            'за 2 часа' => 'за 2 рабочих часа',
            'within 2 hours' => 'within 2 working hours',
            'Within 2 hours' => 'Within 2 working hours',
            'in 2 hours' => 'in 2 working hours',
            '2 soat ichida' => '2 ish soati ichida',
            '2 soatda' => '2 ish soatida',

            // Customs clearance usually takes 1–2 working days with a full set of documents.
            'Обычно от 1 рабочего дня' => 'Обычно 1–2 рабочих дня',
            'Usually from 1 business day' => 'Usually 1–2 business days',
            'Odatda 1 ish kunidan' => 'Odatda 1–2 ish kuni',

            // Transit times as in the guide and on the direction pages.
            '25–45' => '30–45',
            'На большинстве маршрутов фура обычно в пути 5–14 дней' => 'Фура обычно в пути от 1–3 дней по Центральной Азии до 12–20 дней из Европы',
            'On most routes a truck is usually on the way 5 to 14 days' => 'A truck is usually on the way from 1–3 days within Central Asia to 12–20 days from Europe',
            'Aksariyat yoʻnalishlarda fura odatda 5–14 kun yoʻlda boʻladi' => 'Fura odatda Markaziy Osiyo ichida 1–3 kundan Yevropadan 12–20 kungacha yoʻlda boʻladi',
            'автомобилем на большинстве маршрутов 5–14 дней' => 'автомобилем — от 1–3 дней по Центральной Азии до 12–20 дней из Европы',
            'by road 5 to 14 days on most routes' => 'by road from 1–3 days within Central Asia to 12–20 days from Europe',
            'avtomobilda aksariyat yoʻnalishlarda 5–14 kun' => 'avtomobilda Markaziy Osiyo ichida 1–3 kundan Yevropadan 12–20 kungacha',
            'занимает обычно 7–30 дней' => 'занимает ориентировочно 12–45 дней',
            'usually take 7 to 30 days' => 'take approximately 12 to 45 days',
            'odatda 7–30 kun oladi' => 'taxminan 12–45 kun oladi',
            'Обычный срок доставки на основных направлениях — 12–20 дней в зависимости от маршрута.' => 'Ж/д контейнер из России обычно идёт 10–16 дней, из Китая — 15–25 дней, а вагон из Казахстана — ориентировочно 5–10 дней.',
            'On the main routes the typical transit time is 12–20 days depending on the route.' => 'A rail container usually takes 10–16 days from Russia and 15–25 days from China, and a wagon from Kazakhstan approximately 5–10 days.',
            'Asosiy yoʻnalishlarda odatiy yetkazish muddati — yoʻnalishga qarab 12–20 kun.' => 'Temir yoʻl konteyneri Rossiyadan odatda 10–16 kun, Xitoydan 15–25 kun, Qozogʻistondan vagon esa taxminan 5–10 kun yuradi.',

            // Sea freight goes through the ports the page describes, not only China, the UAE and Turkey.
            'судно до порта Китая, ОАЭ, Турции или другой страны' => 'судно до порта Китая, Турции, Грузии, ОАЭ, Ирана или Балтии',
            'через Шанхай, Нинбо, Джебель-Али, Мерсин и другие крупные порты' => 'через Шанхай, Нинбо, Мерсин, Поти, Джебель-Али, Бендер-Аббас, Клайпеду и другие порты',
            'a vessel to a port in China, the UAE, Turkey or another country' => 'a vessel to a port in China, Turkey, Georgia, the UAE, Iran or the Baltics',
            'via Shanghai, Ningbo, Jebel Ali, Mersin and other major ports' => 'via Shanghai, Ningbo, Mersin, Poti, Jebel Ali, Bandar Abbas, Klaipeda and other ports',
            'Xitoy, BAA, Turkiya yoki boshqa davlat portigacha kema' => 'Xitoy, Turkiya, Gruziya, BAA, Eron yoki Boltiqboʻyi portigacha kema',
            'Shanxay, Ningbo, Jabal Ali, Mersin va boshqa yirik portlar' => 'Shanxay, Ningbo, Mersin, Poti, Jabal Ali, Bandar-Abbos, Klaypeda va boshqa portlar',

            // One Uzbek spelling of the place names.
            'Shimkent' => 'Chimkent',
            'Gʻisht-Koʻprik' => 'Gʻishtkoʻprik',
            'Saryogʻoch' => 'Sariogʻoch',
            'Dostyk yoki' => 'Doʻstlik yoki',
            'Dostiq yoki' => 'Doʻstlik yoki',
            'Dostiq stansiyasi' => 'Doʻstlik stansiyasi',
            'Altynkol oʻtish' => 'Oltinkoʻl oʻtish',
            'Altynkol orqali' => 'Oltinkoʻl orqali',
            'Aktauga' => 'Oqtovga',
            '<li>Irkeshtam yoki' => '<li>Irkeshtom yoki',
            'Iu' => 'Yiwu',
            'Nogabarit' => 'Katta gabaritli',
            'nogabarit' => 'katta gabaritli',

            // Titles up to 65 and descriptions up to 160 characters, so search engines show them whole.
            'Telefon +998 94 660 26 96, Istanbul' => 'Tel. +998 94 660 26 96, Istanbul',
            'Toshkentdan hujjat va posilkalarni kuryerlik yetkazish — EGS Group' => 'Toshkentdan kuryerlik yetkazish: hujjat va posilkalar — EGS Group',
            'Courier delivery of documents, samples and parcels from Tashkent across Uzbekistan and to 200+ countries: same-day pickup, customs paperwork and tracking by EGS Group.' => 'Courier delivery of documents, samples and parcels from Tashkent across Uzbekistan and to 200+ countries: same-day pickup, customs paperwork and tracking.',
            'Курьерская доставка документов, образцов и посылок из Ташкента по Узбекистану и в 200+ стран: забор в день обращения, таможенные документы и трек-номер. EGS Group.' => 'Курьерская доставка документов, образцов и посылок из Ташкента по Узбекистану и в 200+ стран: забор в день обращения, таможенные документы и трек-номер.',
            'Oʻzbekistonga temir yoʻl tashuvi: konteyner va vagonlar — EGS Group' => 'Oʻzbekistonga temir yoʻl tashuvi: konteyner, vagon — EGS Group',
            'Rail freight to Uzbekistan from China, Russia, Kazakhstan and Europe: 20/40 ft containers and wagons, SMGS waybills, customs and delivery from the station in Tashkent.' => 'Rail freight to Uzbekistan from China, Russia, Kazakhstan and Europe: 20/40 ft containers and wagons, SMGS waybill, customs and delivery to your door.',
            'Железнодорожные перевозки в Узбекистан из Китая, России, Казахстана и Европы: контейнеры 20/40 футов и вагоны, накладная СМГС, растаможка и доставка от станции в Ташкенте.' => 'Ж/д перевозки в Узбекистан из Китая, России, Казахстана и Европы: контейнеры 20/40 футов и вагоны, накладная СМГС, растаможка и доставка от станции.',
            'Xitoy, Rossiya, Qozogʻiston va Yevropadan Oʻzbekistonga temir yoʻl tashuvi: 20/40 futlik konteyner va vagonlar, SMGS yuk xati, bojxona va Toshkentda stansiyadan yetkazish.' => 'Xitoy, Rossiya, Qozogʻiston va Yevropadan Oʻzbekistonga temir yoʻl tashuvi: 20/40 futlik konteyner va vagonlar, SMGS yuk xati, bojxona va yetkazish.',
            'Oʻzbekistonga avtomobilda yuk tashish va yigʻma yuklar — EGS Group' => 'Oʻzbekistonga fura bilan yuk tashish va yigʻma yuklar — EGS Group',
            'Road freight to Tashkent from China, Turkey, Russia and Europe: full truckloads and groupage, reefers, ADR, CMR and TIR, GPS tracking in Zanjeer. Quote in 2 hours.' => 'Road freight to Tashkent from China, Turkey, Russia and Europe: FTL and groupage, reefers, ADR, CMR and TIR, GPS tracking. Quote in 2 working hours.',
            'Автоперевозки в Узбекистан фурой из Китая, Турции, России и Европы: FTL и сборные грузы, рефрижераторы, ADR, CMR и TIR, GPS-трекинг в Zanjeer. Расчёт за 2 часа.' => 'Автоперевозки в Узбекистан из Китая, Турции, России и Европы: FTL и сборные грузы, рефрижераторы, ADR, CMR и TIR, GPS-трекинг. Расчёт за 2 рабочих часа.',
            'Xitoy, Turkiya, Rossiya va Yevropadan Toshkentga fura bilan yuk tashish: FTL va yigʻma yuklar, refrijerator, ADR, CMR va TIR, Zanjeerda GPS kuzatuv. Narx 2 soatda.' => 'Xitoy, Turkiya, Rossiya va Yevropadan Toshkentga fura bilan yuk tashish: FTL va yigʻma yuklar, refrijerator, ADR, CMR, TIR, GPS kuzatuv. Narx 2 ish soatida.',
            'Air freight to Uzbekistan from China, Turkey, Korea and Europe: partner airline flights to Tashkent in usually 1–5 days, air waybill, customs and door-to-door delivery.' => 'Air freight to Tashkent from China, Turkey, Korea and Europe: partner airline flights, usually 1–5 days, air waybill, customs and door-to-door delivery.',
            'Dangerous goods to Tashkent under ADR, IMDG, IATA DGR and SMGS: chemicals, lithium batteries, paints and gases. SDS check, packaging and documents. Quote in 2 hours.' => 'Dangerous goods to Tashkent under ADR, IMDG, IATA DGR and SMGS: chemicals, lithium batteries, paints and gases, with SDS check, packaging and documents.',
            'Toshkentga xavfli yuklarni ADR, IMDG, IATA DGR va SMGS boʻyicha tashish: kimyo, akkumulyatorlar, boʻyoqlar, gazlar. MSDS tekshiruvi, hujjatlar. Narx 2 soatda.' => 'Toshkentga xavfli yuklarni ADR, IMDG, IATA DGR va SMGS boʻyicha tashish: kimyo, akkumulyatorlar, boʻyoqlar, gazlar. MSDS tekshiruvi, qadoqlash va hujjatlar.',
            'Groupage cargo to Tashkent from China, Turkey, Europe and Russia: consolidation in Yiwu, Guangzhou and Istanbul, LTL, LCL and air, customs. Quote in 2 hours.' => 'Groupage cargo to Tashkent from China, Turkey, Europe and Russia: consolidation in Yiwu, Guangzhou and Istanbul, LTL, LCL and air, customs clearance.',
            'Multimodal freight to Tashkent and Uzbekistan: sea, rail, road and air in one route, the Middle Corridor, one contract, customs and Zanjeer tracking by EGS Group.' => 'Multimodal freight to Uzbekistan: sea, rail, road and air in one route, the Middle Corridor, one contract, customs and Zanjeer tracking by EGS Group.',
            'Ocean freight to Tashkent via ports of China, the UAE and Turkey with rail or road delivery: FCL, LCL and reefer containers, bill of lading and customs by EGS Group.' => 'Ocean freight to Tashkent via ports of China, Turkey, Georgia and the Baltics with rail or road delivery: FCL, LCL, reefer containers, customs.',
            'Морские перевозки в Узбекистан через порты Китая, ОАЭ и Турции с доставкой до Ташкента: FCL, LCL, рефконтейнеры, коносамент и растаможка от EGS Group.' => 'Морские перевозки в Узбекистан через порты Китая, Турции, Грузии и Балтии с доставкой до Ташкента: FCL, LCL, рефконтейнеры, коносамент и растаможка.',
            'Xitoy, BAA va Turkiya portlari orqali Oʻzbekistonga dengiz tashuvi, Toshkentgacha yetkazish: FCL, LCL, refkonteyner, konosament va bojxona — EGS Group.' => 'Xitoy, Turkiya, Gruziya va Boltiqboʻyi portlari orqali Oʻzbekistonga dengiz tashuvi, Toshkentgacha yetkazish: FCL, LCL, refkonteyner va bojxona.',
            'Reefer transport to and from Uzbekistan: food, medicines and fruit and vegetable exports by reefer truck, reefer container and air, with phytosanitary papers. Quote in 2 hours.' => 'Reefer transport to and from Uzbekistan: food, medicines, fruit and vegetable exports by reefer truck, reefer container and air. Quote in 2 working hours.',
            'Рефрижераторные перевозки в Узбекистан и из Узбекистана: продукты, лекарства, экспорт фруктов и овощей, рефконтейнеры и авиа, фитосертификаты. Расчёт за 2 часа.' => 'Рефрижераторные перевозки в Узбекистан и из Узбекистана: продукты, лекарства, экспорт фруктов и овощей, рефконтейнеры и авиа. Расчёт за 2 рабочих часа.',
            'Oʻzbekistonga va Oʻzbekistondan refrijerator tashuvi: oziq-ovqat, dori-darmon, meva-sabzavot eksporti, refkonteyner va havo yoʻli, fitosertifikat. Narx 2 soatda.' => 'Oʻzbekistonga va Oʻzbekistondan refrijerator tashuvi: oziq-ovqat, dori-darmon, meva-sabzavot eksporti, refkonteyner va havo yoʻli. Narx 2 ish soatida.',
            'Freight from Germany, Poland, Italy and the Baltics to Uzbekistan: trucks, groupage, Middle Corridor, sea and air, EU consolidation and customs. Office in Vilnius.' => 'Freight from Germany, Poland, Italy and the Baltics to Uzbekistan: trucks, groupage, Middle Corridor, sea and air, EU consolidation and customs.',
            'Freight Cost to Uzbekistan: How the Price Is Calculated — EGS Group' => 'Freight Cost to Uzbekistan: How It Is Calculated — EGS Group',
            'Стоимость грузоперевозки в Узбекистан: как считают цену — EGS Group' => 'Стоимость грузоперевозки в Узбекистан: расчёт цены — EGS Group',
            'Ekspeditor Oʻzbekistonga yetkazish narxini qanday hisoblaydi: narx tarkibi, havo, dengiz va avto uchun toʻlanadigan ogʻirlik, boj va 12% QQS hamda qanday kamroq toʻlash mumkin.' => 'Oʻzbekistonga yetkazish narxi qanday hisoblanadi: narx tarkibi, havo, dengiz va avto uchun toʻlanadigan ogʻirlik, boj va 12% QQS, qanday kamroq toʻlash mumkin.',
            'Oʻzbekistonga tovar olib kirish uchun qanday hujjatlar kerak: shartnoma, invoys, qadoqlash varaqasi, CMR yoki AWB, kelib chiqish sertifikati, sertifikatlar va ruxsatnomalar.' => 'Oʻzbekistonga tovar olib kirish uchun hujjatlar: shartnoma, invoys, qadoqlash varaqasi, CMR yoki AWB, kelib chiqish sertifikati, sertifikatlar va ruxsatnomalar.',
            'Xitoy, Turkiya, Rossiya, Yevropa va Koreyadan Toshkentga yuk fura, temir yoʻl, dengiz va havo orqali qancha vaqtda yetadi: taxminiy muddatlar va ularga nima taʼsir qiladi.' => 'Xitoy, Turkiya, Rossiya, Yevropa va Koreyadan Toshkentga yuk fura, temir yoʻl, dengiz va havoda qancha yuradi: taxminiy muddatlar va ularga nima taʼsir qiladi.',
        ];
    }

    /**
     * Whether a text is the earlier version of a draft: the corrections of the content audit turn it into the draft.
     */
    protected function isEarlierDraft(mixed $current, mixed $draft): bool
    {
        return is_string($current) && is_string($draft) && $current !== $draft && strtr($current, $this->corrections()) === $draft;
    }

    /**
     * Whether a text is still empty, the design original or one of the earlier drafts, so nobody has edited it yet.
     *
     * @param  string|list<string>|null  $original
     */
    protected function isUnchanged(?string $current, string|array|null $original): bool
    {
        return blank($current) || in_array($current, (array) $original, true);
    }
}
