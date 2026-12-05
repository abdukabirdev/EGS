<?php

namespace Database\Seeders;

use App\Filament\Pages\ManageSolutionsPage;
use App\Filament\Support\ContentReviewStatus;
use App\Models\ContentReview;
use App\Models\Direction;
use App\Models\Office;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Models\Solution;
use Database\Seeders\SeoContent\Directions\CentralAsia;
use Database\Seeders\SeoContent\Directions\China;
use Database\Seeders\SeoContent\Directions\Europe;
use Database\Seeders\SeoContent\Directions\Korea;
use Database\Seeders\SeoContent\Directions\Russia;
use Database\Seeders\SeoContent\Directions\Turkey;
use Database\Seeders\SeoContent\Guides\FreightCost;
use Database\Seeders\SeoContent\Guides\ImportDocuments;
use Database\Seeders\SeoContent\Guides\TransitTimes;
use Database\Seeders\SeoContent\Responsibility;
use Database\Seeders\SeoContent\ServicePages;
use Database\Seeders\SeoContent\Services\AirFreight;
use Database\Seeders\SeoContent\Services\CourierDelivery;
use Database\Seeders\SeoContent\Services\DangerousGoods;
use Database\Seeders\SeoContent\Services\GroupageCargo;
use Database\Seeders\SeoContent\Services\MultimodalLogistics;
use Database\Seeders\SeoContent\Services\OceanFreight;
use Database\Seeders\SeoContent\Services\OversizedCargo;
use Database\Seeders\SeoContent\Services\RailFreight;
use Database\Seeders\SeoContent\Services\RoadFreight;
use Database\Seeders\SeoContent\Services\TemperatureControlledCargo;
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
        $this->replaceSettingTexts('hero', $this->hero());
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
        $this->replaceSettingTexts('directions_page', $this->directionsPage());
        $this->replaceSettingTexts('facts_page', $this->factsPage());
        $this->addResponsibilityBlock();

        foreach ($this->pageSearchTexts() as $group => $texts) {
            $this->replaceSettingTexts($group, $texts);
        }

        $this->createSolution(ServicePages::customsClearance());

        foreach ([GroupageCargo::page(), DangerousGoods::page(), OversizedCargo::page(), TemperatureControlledCargo::page()] as $cargoType) {
            $this->createSolution($cargoType);
        }

        foreach ([RoadFreight::page(), AirFreight::page(), OceanFreight::page(), RailFreight::page(), MultimodalLogistics::page(), CourierDelivery::page()] as $page) {
            $this->expandSolution($page);
        }

        $this->updateHeadOffice();
        $this->addEmptyOffices();

        foreach ([China::page(), Turkey::page(), Russia::page(), Europe::page(), CentralAsia::page(), Korea::page()] as $direction) {
            $this->createDirection($direction);
        }

        foreach ([TransitTimes::post(), FreightCost::post(), ImportDocuments::post()] as $index => $guide) {
            $this->createGuide($guide, Carbon::parse('2026-12-05 09:00')->addMinutes($index * 10));
        }

        Cache::memo()->forget(Setting::CACHE_KEY);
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
                if ($this->isUnchanged($value[$locale] ?? null, $original)) {
                    $value[$locale] = $draft;
                }
            }

            $solution->{$attribute} = $value;
        }

        if (blank($solution->faqs)) {
            $solution->faqs = $page['faqs'];
        }

        if ($solution->isDirty() && $solution->isReviewed()) {
            $solution->markReviewed(false);
        }

        $solution->save();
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
                'en' => [null, 'Freight to Uzbekistan from China, Turkey, Russia, Europe — EGS Group'],
                'ru' => [null, 'Грузоперевозки из Китая, Турции, России, Европы в Узбекистан — EGS Group'],
                'uz' => [null, 'Xitoy, Turkiya, Rossiya, Yevropadan Oʻzbekistonga yuk tashish — EGS Group'],
            ],
            'seo_description' => [
                'en' => [null, 'EGS Group ships cargo between Uzbekistan and China, Turkey, Russia, Europe, South Korea and Central Asia by road, rail, air and sea, with customs clearance.'],
                'ru' => [null, 'EGS Group доставляет грузы между Узбекистаном и Китаем, Турцией, Россией, Европой, Южной Кореей и Центральной Азией: авто, ж/д, авиа, море и растаможка.'],
                'uz' => [null, 'EGS Group Oʻzbekiston va Xitoy, Turkiya, Rossiya, Yevropa, Janubiy Koreya hamda Markaziy Osiyo oʻrtasida yuk tashiydi: avto, temir yoʻl, havo, dengiz va bojxona.'],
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
     * Uzbekistan) instead of the bare page heading. Only empty fields are filled.
     *
     * @return array<string, array<string, array<string, array{0: null, 1: string}>>>
     */
    protected function pageSearchTexts(): array
    {
        $texts = [
            'about_page' => [
                'seo_title' => [
                    'en' => 'About EGS Group — Freight Forwarder in Tashkent, Uzbekistan',
                    'ru' => 'О компании EGS Group — логистика и экспедирование в Ташкенте',
                    'uz' => 'EGS Group haqida — Toshkentdagi logistika kompaniyasi',
                ],
                'seo_description' => [
                    'en' => 'EGS Group is a Tashkent freight forwarder founded in 2013: international road, rail, air and sea shipping, customs clearance, offices in Uzbekistan and abroad.',
                    'ru' => 'EGS Group — экспедитор из Ташкента с 2013 года: международные грузоперевозки авто, ж/д, авиа и морем, таможенное оформление, офисы в Узбекистане и за рубежом.',
                    'uz' => 'EGS Group — 2013-yildan beri Toshkentdagi ekspeditor: avto, temir yoʻl, havo va dengiz orqali xalqaro yuk tashish, bojxona, Oʻzbekiston va xorijdagi ofislar.',
                ],
            ],
            'solutions_page' => [
                'seo_title' => [
                    'en' => 'Freight Services to and from Uzbekistan — EGS Group',
                    'ru' => 'Услуги грузоперевозок в Узбекистан и из Узбекистана — EGS Group',
                    'uz' => 'Oʻzbekistonga va Oʻzbekistondan yuk tashish — EGS Group',
                ],
                'seo_description' => [
                    'en' => 'Road, rail, air, sea, multimodal and courier shipping with customs clearance in Tashkent. Get a freight quote for your cargo within 2 hours.',
                    'ru' => 'Автомобильные, железнодорожные, авиа-, морские, мультимодальные и курьерские перевозки, таможенное оформление в Ташкенте. Расчёт стоимости за 2 часа.',
                    'uz' => 'Avtomobil, temir yoʻl, havo, dengiz, multimodal va kuryerlik tashuvlari hamda Toshkentda bojxona rasmiylashtiruvi. Narxni 2 soatda hisoblaymiz.',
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
                    'uz' => 'EGS Group bosh ofisi Toshkentda: Botir Zokirov koʻchasi, 1A/1, Nest One biznes markazi. Telefon +998 94 660 26 96, Istanbul, Moskva, Vilnyus va Seuldagi ofislar.',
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
            fn (array $fields): array => array_map(fn (array $locales): array => array_map(fn (string $draft): array => [null, $draft], $locales), $fields),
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
     * brand), the slogan with the services in the language of the page, and the title and description for search.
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
                'ru' => ['No Borders Only Solutions', 'No borders, only solutions: авто-, ж/д, авиа- и морские перевозки с таможенным оформлением с 2013 года.'],
                'uz' => ['No Borders Only Solutions', 'No borders, only solutions: 2013-yildan beri avtomobil, temir yoʻl, havo va dengiz orqali yuk tashish hamda bojxona rasmiylashtiruvi.'],
            ],
            'seo_title' => [
                'en' => [null, 'International Freight Forwarding in Uzbekistan — EGS Group'],
                'ru' => [null, 'Грузоперевозки в Узбекистан и из Узбекистана — EGS Group'],
                'uz' => [null, 'Oʻzbekistonda xalqaro yuk tashish — EGS Group'],
            ],
            'seo_description' => [
                'en' => [null, 'EGS Group is a Tashkent freight forwarder since 2013: road, rail, air, sea and multimodal shipping between Uzbekistan, the CIS, China, Turkey and Europe, with customs clearance.'],
                'ru' => [null, 'EGS Group — экспедитор из Ташкента с 2013 года: авто-, ж/д, авиа-, морские и мультимодальные перевозки между Узбекистаном, СНГ, Китаем, Турцией и Европой. Таможенное оформление.'],
                'uz' => [null, 'EGS Group — 2013-yildan beri Toshkentdagi ekspeditor: Oʻzbekiston, MDH, Xitoy, Turkiya va Yevropa boʻylab avto, temir yoʻl, havo va dengiz yuk tashish, bojxona.'],
            ],
        ];
    }

    /**
     * Replace the texts of a settings group that are still the design original (or empty) with the new drafts.
     *
     * @param  array<string, array<string, array{0: string|list<string>|null, 1: string}>>  $changes  key => locale => [original, draft]
     */
    protected function replaceSettingTexts(string $group, array $changes): void
    {
        $setting = Setting::query()->firstOrNew(['key' => $group]);
        $value = $setting->value ?? [];

        foreach ($changes as $key => $locales) {
            foreach ($locales as $locale => [$original, $draft]) {
                $current = $value[$key][$locale] ?? null;

                if ($this->isUnchanged($current, $original)) {
                    $value[$key][$locale] = $draft;
                }
            }
        }

        $setting->value = $value;
        $setting->save();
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
