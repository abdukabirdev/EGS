<?php

namespace Database\Seeders;

use App\Enums\AdvantageIcon;
use App\Enums\FeatureIcon;
use App\Enums\StatisticIcon;
use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;
use Database\Seeders\Concerns\SeedsSiteContent;
use Illuminate\Database\Seeder;

/**
 * Fills the home page with the EGS Group content in English, Russian and Uzbek.
 *
 * Safe to run again: settings only receive the keys they are missing, and the lists are only completed while their
 * tables hold nothing but seeded records (see {@see SeedsSiteContent::seedList()}), so content edited in the admin
 * panel is never overwritten or duplicated.
 */
class HomePageSeeder extends Seeder
{
    use SeedsSiteContent;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings($this->settings());

        $this->seedList(Statistic::class, $this->statistics(), fn (Statistic $statistic): string => $statistic->label['en'] ?? '');
        $this->seedList(Solution::class, $this->solutions(), fn (Solution $solution): string => (string) $solution->slug);
        $this->seedList(Brand::class, $this->brands(), fn (Brand $brand): string => $brand->name);
        $this->seedList(Advantage::class, $this->advantages(), fn (Advantage $advantage): string => $advantage->title['en'] ?? '');
        $this->seedList(Testimonial::class, $this->testimonials(), fn (Testimonial $testimonial): string => $testimonial->author_name);
    }

    /**
     * The settings groups, keyed by the group.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function settings(): array
    {
        return [
            'hero' => [
                'text' => [
                    'en' => 'No Borders Only Solutions',
                    'ru' => 'No Borders Only Solutions',
                    'uz' => 'No Borders Only Solutions',
                ],
                'image' => null,
                'title' => [
                    'en' => 'EASTLINE GENERAL SERVICES GROUP',
                    'ru' => 'EASTLINE GENERAL SERVICES GROUP',
                    'uz' => 'EASTLINE GENERAL SERVICES GROUP',
                ],
                'video' => $this->storeImage('hero.mp4', 'site'),
            ],
            'about' => [
                'body' => [
                    'en' => 'We organise road, rail, air, container and multimodal transport. We work with China, Turkey, Russia, Europe, South Korea and Central Asia. We consolidate cargo and move equipment as well as temperature-controlled, regulated and special cargo.',
                    'ru' => "Мы организуем автомобильные, железнодорожные, авиационные,\nконтейнерные и мультимодальные перевозки.\nРаботаем по направлениям Китай, Турция, Россия, Европа,\nЮжная Корея и Центральная Азия.\nОрганизуем консолидацию грузов, перевозку оборудования,\nтемпературных, режимных и специальных грузов.",
                    'uz' => 'Avtomobil, temir yoʻl, havo, konteyner va multimodal tashishlarni tashkil qilamiz. Xitoy, Turkiya, Rossiya, Yevropa, Janubiy Koreya va Markaziy Osiyo yoʻnalishlarida ishlaymiz. Yuklarni konsolidatsiya qilamiz, uskunalar, harorat rejimidagi, maxsus rejimli va maxsus yuklarni tashiymiz.',
                ],
                'image' => $this->storeImage('egs-anniversary.jpg', 'site'),
                'heading' => [
                    'en' => 'EGS Group connects Uzbekistan with the world',
                    'ru' => 'EGS Group соединяет Узбекистан с миром',
                    'uz' => 'EGS Group Oʻzbekistonni dunyo bilan bogʻlaydi',
                ],
                'heading_muted' => [
                    'en' => 'We help businesses build reliable supply chains by managing shipments between Uzbekistan and destinations worldwide.',
                    'ru' => 'Мы помогаем бизнесу выстраивать надёжные цепочки поставок, управляя перевозками между Узбекистаном и направлениями по всему миру.',
                    'uz' => 'Oʻzbekiston va dunyoning turli manzillari oʻrtasidagi yuk tashishlarni boshqarib, bizneslarga ishonchli taʼminot zanjirlarini qurishga yordam beramiz.',
                ],
            ],
            'services' => [
                'heading' => [
                    'en' => 'Our services',
                    'ru' => 'Наши услуги',
                    'uz' => 'Bizning xizmatlarimiz',
                ],
                'intro_left' => [
                    'en' => 'Every type of transport — in one solution.',
                    'ru' => 'Все виды перевозок — в одном решении.',
                    'uz' => 'Barcha turdagi tashishlar — bitta yechimda.',
                ],
                'intro_right' => [
                    'en' => 'Road freight (FTL, LTL, ADR, general cargo), container shipping (FCL, LCL), air, rail wagon and multimodal transport — we choose the option that suits your cargo.',
                    'ru' => 'Автоперевозки (FTL, LTL, ADR, генеральные грузы), контейнерные (FCL, LCL), авиа-, вагонные и мультимодальные перевозки — подберём вариант под ваш груз.',
                    'uz' => 'Avtomobil tashishlari (FTL, LTL, ADR, umumiy yuklar), konteyner (FCL, LCL), havo, vagon va multimodal tashishlar — yukingizga mos variantni tanlaymiz.',
                ],
            ],
            'advantages' => [
                'heading' => [
                    'en' => 'Our case studies',
                    'ru' => 'Наши кейсы',
                    'uz' => 'Bizning keyslarimiz',
                ],
            ],
            'news' => [
                'heading' => [
                    'en' => 'Our mission',
                    'ru' => 'Наша миссия',
                    'uz' => 'Bizning missiyamiz',
                ],
            ],
            'quote' => [
                'text' => [
                    'en' => 'Tell us where your cargo is going and when it needs to move. We’ll help you find the right shipping option and estimate the cost.',
                    'ru' => 'Расскажите, куда и когда нужно доставить груз. Мы подберём оптимальный способ перевозки и рассчитаем стоимость.',
                    'uz' => 'Yukingiz qayerga va qachon yetkazilishi kerakligini ayting. Biz toʻgʻri tashish usulini tanlab, narxini hisoblab beramiz.',
                ],
                'image' => $this->storeImage('quote-truck.jpg', 'site'),
                'heading' => [
                    'en' => 'Send us a request for a rate quote',
                    'ru' => 'Отправьте нам запрос для расчёта ставки',
                    'uz' => 'Tarifni hisoblash uchun bizga soʻrov yuboring',
                ],
            ],
            'footer' => [
                'text' => [
                    'en' => 'Get a reliable logistics solution tailored to your shipment. Tell us where it needs to go — we’ll handle the rest.',
                    'ru' => 'Получите надёжное логистическое решение для вашего груза. Скажите, куда его доставить, — об остальном позаботимся мы.',
                    'uz' => 'Yukingiz uchun ishonchli logistika yechimini oling. Uni qayerga yetkazish kerakligini ayting — qolganini oʻzimiz hal qilamiz.',
                ],
                'heading' => [
                    'en' => 'Ready to Move Your Business Forward?',
                    'ru' => 'Готовы двигать бизнес вперёд?',
                    'uz' => 'Biznesingizni oldinga siljitishga tayyormisiz?',
                ],
            ],
            'contacts' => [
                'email' => 'info@egsgroup.uz',
                'phone' => '+998 94 660 26 96',
                'twitter' => null,
                'facebook' => null,
                'linkedin' => 'https://www.linkedin.com/company/egsgroup/',
                'telegram' => null,
                'instagram' => 'https://www.instagram.com/egsgroup.uz?',
                'account_url' => null,
                'sales_email' => 'sales12@egsgroup.uz',
                'office_email' => 'info@egsgroup.uz',
                'office_phone' => '+998 94 660 26 96',
                'careers_email' => 'hr1@egsgroup.uz',
                'vacancies_url' => null,
                'telegram_channel' => 'https://t.me/egsgroup_uz',
            ],
            'company' => [
                'address' => [
                    'en' => 'Uzbekistan, Tashkent, Shaykhantakhur district, Nest One business centre, block E, 5th floor',
                    'ru' => 'Узбекистан, Ташкент, Шайхантаурский район, Б/Ц Nest one, E блок, 5 этаж',
                    'uz' => 'Oʻzbekiston, Toshkent, Shayxontohur tumani, Nest One biznes markazi, E blok, 5-qavat',
                ],
                'tagline' => [
                    'en' => 'International logistics & freight forwarding',
                    'ru' => 'Международная логистика и экспедирование грузов',
                    'uz' => 'Xalqaro logistika va yuk ekspeditorligi',
                ],
                'telegram_note' => [
                    'en' => 'Usually replies within 15 minutes during working hours',
                    'ru' => 'Обычно отвечаем в течение 15 минут в рабочее время',
                    'uz' => 'Ish vaqtida odatda 15 daqiqa ichida javob beramiz',
                ],
                'working_hours' => [
                    'en' => 'Mon–Sat, 09:00–18:00',
                    'ru' => 'Пн–Сб, 09:00–18:00',
                    'uz' => 'Du–Sh, 09:00–18:00',
                ],
                'office_address' => [
                    'en' => 'Tashkent, Shaykhantakhur district, Nest One business centre, block E, 5th floor',
                    'ru' => 'Ташкент, Шайхантаурский район, Б/Ц Nest one, E блок, 5 этаж',
                    'uz' => 'Toshkent, Shayxontohur tumani, Nest One biznes markazi, E blok, 5-qavat',
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function statistics(): array
    {
        return [
            [
                'label' => [
                    'en' => 'Years on the market',
                    'ru' => 'Лет на рынке',
                    'uz' => 'Bozordagi yillar',
                ],
                'value' => '13+',
                'caption' => [
                    'en' => 'On the market since 2013',
                    'ru' => 'На рынке с 2013 года',
                    'uz' => '2013-yildan beri bozorda',
                ],
                'icon' => StatisticIcon::Cargo,
                'sort_order' => 0,
                'show_on_home' => true,
                'show_on_about' => true,
            ],
            [
                'label' => [
                    'en' => 'Employees',
                    'ru' => 'Сотрудников',
                    'uz' => 'Xodimlar',
                ],
                'value' => '150+',
                'caption' => [
                    'en' => 'Logisticians, brokers and managers in 5 countries',
                    'ru' => 'Логисты, брокеры и менеджеры в 5 странах',
                    'uz' => '5 ta davlatdagi logistlar, brokerlar va menejerlar',
                ],
                'icon' => StatisticIcon::Clients,
                'sort_order' => 1,
                'show_on_home' => true,
                'show_on_about' => true,
            ],
            [
                'label' => [
                    'en' => 'Offices',
                    'ru' => 'Офисов',
                    'uz' => 'Ofislar',
                ],
                'value' => '16',
                'caption' => [
                    'en' => '4 international and 12 regional',
                    'ru' => '4 международных и 12 региональных',
                    'uz' => '4 ta xalqaro va 12 ta hududiy',
                ],
                'icon' => StatisticIcon::Globe,
                'sort_order' => 2,
                'show_on_home' => true,
                'show_on_about' => true,
            ],
            [
                'label' => [
                    'en' => 'Shipments in 2025',
                    'ru' => 'Перевозок в 2025',
                    'uz' => '2025-yilda tashishlar',
                ],
                'value' => '13 000+',
                'caption' => [
                    'en' => 'Road, rail, air and container',
                    'ru' => 'Авто, ж/д, авиа и контейнеры',
                    'uz' => 'Avtomobil, temir yoʻl, havo va konteyner',
                ],
                'icon' => null,
                'sort_order' => 3,
                'show_on_home' => false,
                'show_on_about' => true,
            ],
            [
                'label' => [
                    'en' => 'Clients',
                    'ru' => 'Клиентов',
                    'uz' => 'Mijozlar',
                ],
                'value' => '100 000+',
                'caption' => [
                    'en' => 'One of the top 3 freight forwarders in Uzbekistan',
                    'ru' => 'Входим в ТОП-3 логистических компаний Узбекистана',
                    'uz' => 'Oʻzbekistondagi TOP-3 logistika kompaniyalaridan biri',
                ],
                'icon' => null,
                'sort_order' => 4,
                'show_on_home' => false,
                'show_on_about' => false,
            ],
        ];
    }

    /**
     * The services: a slide on the home page and a page in the solutions catalog each.
     *
     * @return list<array<string, mixed>>
     */
    protected function solutions(): array
    {
        return [
            [
                'title' => [
                    'en' => 'Road Freight',
                    'ru' => 'Автоперевозки',
                    'uz' => 'Avtomobil tashuvi',
                ],
                'slug' => 'road-freight',
                'icon' => FeatureIcon::Truck,
                'description' => [
                    'en' => 'Flexible road transport across local and international routes, coordinated from pickup to final delivery.',
                    'ru' => 'Гибкие автомобильные перевозки по местным и международным маршрутам — от забора груза до финальной доставки.',
                    'uz' => 'Mahalliy va xalqaro yoʻnalishlarda moslashuvchan avtomobil tashuvi — yukni olishdan yakuniy yetkazishgacha.',
                ],
                'summary' => [
                    'en' => 'FTL and LTL transport across Central Asia, Europe and the CIS with GPS tracking on every truck.',
                    'ru' => 'FTL- и LTL-перевозки по Центральной Азии, Европе и СНГ с GPS-трекингом каждой машины.',
                    'uz' => 'Markaziy Osiyo, Yevropa va MDH boʻylab FTL va LTL tashuvlari, har bir mashinada GPS kuzatuv.',
                ],
                'intro' => [
                    'en' => 'Reliable FTL and LTL transport across Central Asia, Europe and the CIS — planned, tracked and delivered by one team.',
                    'ru' => 'Надёжные FTL- и LTL-перевозки по Центральной Азии, Европе и СНГ — планирует, отслеживает и доставляет одна команда.',
                    'uz' => 'Markaziy Osiyo, Yevropa va MDH boʻylab ishonchli FTL va LTL tashuvlari — bitta jamoa rejalashtiradi, kuzatadi va yetkazadi.',
                ],
                'transit_time' => [
                    'en' => '1–20 days',
                    'ru' => '1–20 дней',
                    'uz' => '1–20 kun',
                ],
                'best_for' => [
                    'en' => 'Regular B2B supplies',
                    'ru' => 'Регулярные B2B-поставки',
                    'uz' => 'Muntazam B2B yetkazmalar',
                ],
                'overview_heading' => [
                    'en' => 'Road freight is the backbone of trade in Central Asia — and the service we know best.',
                    'ru' => 'Автоперевозки — основа торговли в Центральной Азии и услуга, которую мы знаем лучше всего.',
                    'uz' => 'Avtomobil tashuvi — Markaziy Osiyo savdosining asosi va biz eng yaxshi biladigan xizmat.',
                ],
                'overview_body' => [
                    'en' => "We move full (FTL) and groupage (LTL) loads between China, Turkey, Europe, Russia and every Central Asian country. Every shipment has its own manager who plans the route, picks the vehicle — curtain-sider, reefer, oversized or dangerous goods (ADR) — and prepares the CMR, TIR and customs documents.\n\nWhile the cargo is on the way we track it in real time in our own Zanjeer system and tell you about every border crossing. Typical transit time is 5–14 days depending on the route.",
                    'ru' => "Мы перевозим полные (FTL) и сборные (LTL) грузы между Китаем, Турцией, Европой, Россией и всеми странами Центральной Азии. За каждой перевозкой закреплён менеджер: он строит маршрут, подбирает транспорт — тент, рефрижератор, негабарит или опасные грузы (ADR) — и готовит CMR, TIR и таможенные документы.\n\nПока груз в пути, мы отслеживаем его в реальном времени в собственной системе Zanjeer и сообщаем о каждом пересечении границы. Обычный срок доставки — 5–14 дней в зависимости от маршрута.",
                    'uz' => "Xitoy, Turkiya, Yevropa, Rossiya va Markaziy Osiyoning barcha davlatlari oʻrtasida toʻliq (FTL) va yigʻma (LTL) yuklarni tashiymiz. Har bir tashishga menejer biriktiriladi: u yoʻnalishni tuzadi, transportni tanlaydi — tent, refrijerator, katta gabaritli yoki xavfli yuklar (ADR) uchun — hamda CMR, TIR va bojxona hujjatlarini tayyorlaydi.\n\nYuk yoʻlda ekan, uni oʻzimizning Zanjeer tizimida real vaqtda kuzatamiz va har bir chegaradan oʻtish haqida xabar beramiz. Odatiy yetkazish muddati — yoʻnalishga qarab 5–14 kun.",
                ],
                'facts' => [
                    [
                        'label' => [
                            'en' => 'Transit time',
                            'ru' => 'Срок доставки',
                            'uz' => 'Yetkazish muddati',
                        ],
                        'value' => [
                            'en' => '1–20 days',
                            'ru' => '1–20 дней',
                            'uz' => '1–20 kun',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Coverage',
                            'ru' => 'География',
                            'uz' => 'Qamrov',
                        ],
                        'value' => [
                            'en' => 'CIS, Europe, China, Turkey',
                            'ru' => 'СНГ, Европа, Китай, Турция',
                            'uz' => 'MDH, Yevropa, Xitoy, Turkiya',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Formats',
                            'ru' => 'Форматы',
                            'uz' => 'Formatlar',
                        ],
                        'value' => [
                            'en' => 'FTL · LTL · ADR',
                            'ru' => 'FTL · LTL · ADR',
                            'uz' => 'FTL · LTL · ADR',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Tracking',
                            'ru' => 'Отслеживание',
                            'uz' => 'Kuzatish',
                        ],
                        'value' => [
                            'en' => 'GPS, 24/7',
                            'ru' => 'GPS, 24/7',
                            'uz' => 'GPS, 24/7',
                        ],
                    ],
                ],
                'advantages_heading' => [
                    'en' => "Why ship by road\nwith EGS.",
                    'ru' => "Почему автоперевозки\nс EGS.",
                    'uz' => "Nega avtomobil tashuvi\nEGS bilan.",
                ],
                'advantages_intro' => [
                    'en' => 'Six reasons companies across the region trust us with their road freight.',
                    'ru' => 'Шесть причин, по которым компании региона доверяют нам свои автоперевозки.',
                    'uz' => 'Mintaqa kompaniyalari avtomobil tashuvlarini bizga ishonib topshirishining olti sababi.',
                ],
                'advantages' => [
                    [
                        'icon' => 'bolt',
                        'text' => [
                            'en' => 'Express lines and team drivers on priority routes cut transit time by up to 30%.',
                            'ru' => 'Экспресс-линии и сменные экипажи на приоритетных маршрутах сокращают срок доставки до 30%.',
                            'uz' => 'Ustuvor yoʻnalishlarda ekspress liniyalar va almashinuvchi haydovchilar yetkazish muddatini 30% gacha qisqartiradi.',
                        ],
                        'title' => [
                            'en' => 'Fast delivery',
                            'ru' => 'Быстрая доставка',
                            'uz' => 'Tez yetkazish',
                        ],
                    ],
                    [
                        'icon' => 'route',
                        'text' => [
                            'en' => 'Proven corridors and backup routes for every border crossing.',
                            'ru' => 'Проверенные коридоры и запасные маршруты для каждого погранперехода.',
                            'uz' => 'Har bir chegara oʻtish punkti uchun sinalgan yoʻlaklar va zaxira yoʻnalishlar.',
                        ],
                        'title' => [
                            'en' => 'Reliable routes',
                            'ru' => 'Надёжные маршруты',
                            'uz' => 'Ishonchli yoʻnalishlar',
                        ],
                    ],
                    [
                        'icon' => 'map-pin',
                        'text' => [
                            'en' => 'GPS position and shipment stages in our Zanjeer system — your manager shares the status 24/7.',
                            'ru' => 'GPS-позиция и этапы перевозки в системе Zanjeer — менеджер сообщает статус 24/7.',
                            'uz' => 'Zanjeer tizimida GPS-joylashuv va tashish bosqichlari — menejer holat haqida 24/7 xabar beradi.',
                        ],
                        'title' => [
                            'en' => 'Cargo status tracking',
                            'ru' => 'Отслеживание статуса',
                            'uz' => 'Yuk holatini kuzatish',
                        ],
                    ],
                    [
                        'icon' => 'document',
                        'text' => [
                            'en' => 'CMR, TIR, EX-1 and certificates of origin prepared by our brokers.',
                            'ru' => 'CMR, TIR, EX-1 и сертификаты происхождения готовят наши брокеры.',
                            'uz' => 'CMR, TIR, EX-1 va kelib chiqish sertifikatlarini brokerlarimiz tayyorlaydi.',
                        ],
                        'title' => [
                            'en' => 'Help with documents',
                            'ru' => 'Помощь с документами',
                            'uz' => 'Hujjatlar boʻyicha yordam',
                        ],
                    ],
                    [
                        'icon' => 'sliders',
                        'text' => [
                            'en' => 'Dangerous goods (ADR), temperature control, oversized cargo and multi-stop delivery.',
                            'ru' => 'Опасные грузы (ADR), температурный режим, негабарит и доставка с несколькими точками.',
                            'uz' => 'Xavfli yuklar (ADR), harorat rejimi, katta gabaritli yuklar va bir nechta nuqtaga yetkazish.',
                        ],
                        'title' => [
                            'en' => 'Tailored logistics',
                            'ru' => 'Индивидуальная логистика',
                            'uz' => 'Moslashtirilgan logistika',
                        ],
                    ],
                    [
                        'icon' => 'tag',
                        'text' => [
                            'en' => 'One fixed quote with no hidden fees — fuel, tolls and border costs included.',
                            'ru' => 'Одна фиксированная цена без скрытых платежей — топливо, дороги и границы включены.',
                            'uz' => 'Yashirin toʻlovlarsiz bitta qatʼiy narx — yoqilgʻi, yoʻl va chegara xarajatlari kiritilgan.',
                        ],
                        'title' => [
                            'en' => 'Transparent pricing',
                            'ru' => 'Прозрачные цены',
                            'uz' => 'Shaffof narxlar',
                        ],
                    ],
                ],
                'quote_heading' => [
                    'en' => 'Get a road freight quote within 2 working hours.',
                    'ru' => 'Расчёт автоперевозки за 2 рабочих часа.',
                    'uz' => 'Avtomobil tashuvi narxini 2 ish soatida oling.',
                ],
                'image' => $this->storeImage('solution-road.jpg', 'solutions'),
                'sort_order' => 0,
                'show_on_home' => true,
            ],
            [
                'title' => [
                    'en' => 'Air Freight',
                    'ru' => 'Авиаперевозки',
                    'uz' => 'Havo tashuvi',
                ],
                'slug' => 'air-freight',
                'icon' => FeatureIcon::Plane,
                'description' => [
                    'en' => 'Fast air cargo for urgent and high-value shipments, with booking, handling and customs managed for you.',
                    'ru' => 'Быстрая авиадоставка срочных и ценных грузов: бронирование, обработку и таможню мы берём на себя.',
                    'uz' => 'Shoshilinch va qimmatbaho yuklar uchun tezkor havo tashuvi: bron qilish, ishlov berish va bojxonani oʻzimiz hal qilamiz.',
                ],
                'summary' => [
                    'en' => 'Urgent and high-value cargo through partner airlines — airport-to-airport or door-to-door.',
                    'ru' => 'Срочные и ценные грузы рейсами партнёрских авиакомпаний — из аэропорта в аэропорт или от двери до двери.',
                    'uz' => 'Hamkor aviakompaniyalar orqali shoshilinch va qimmatbaho yuklar — aeroportdan aeroportga yoki eshikdan eshikkacha.',
                ],
                'intro' => [
                    'en' => 'Fast air cargo for urgent and high-value shipments — booked with partner airlines and delivered door to door.',
                    'ru' => 'Быстрая авиадоставка срочных и ценных грузов — рейсами партнёрских авиакомпаний и до двери получателя.',
                    'uz' => 'Shoshilinch va qimmatbaho yuklarni tezkor havo orqali yetkazish — hamkor aviakompaniyalar reyslarida, qabul qiluvchining eshigigacha.',
                ],
                'transit_time' => [
                    'en' => '1–5 days',
                    'ru' => '1–5 дней',
                    'uz' => '1–5 kun',
                ],
                'best_for' => [
                    'en' => 'Urgent & high-value cargo',
                    'ru' => 'Срочные и ценные грузы',
                    'uz' => 'Shoshilinch va qimmatbaho yuklar',
                ],
                'overview_heading' => [
                    'en' => 'When time matters most, air freight gets your cargo there in days, not weeks.',
                    'ru' => 'Когда важно время, авиаперевозка доставит груз за дни, а не недели.',
                    'uz' => 'Vaqt muhim boʻlganda havo tashuvi yukingizni haftalarda emas, kunlarda yetkazadi.',
                ],
                'overview_body' => [
                    'en' => "We book space with partner airlines via Tashkent, Dubai, Istanbul and the largest hubs of China and Europe. Your manager finds the best routing, issues the air waybill and arranges pickup, export clearance and delivery at destination.\n\nWe share flight details and cargo status at every stage. We also carry dangerous, temperature-controlled and oversized cargo. Typical transit time is 1–5 days.",
                    'ru' => "Мы бронируем места у партнёрских авиакомпаний через Ташкент, Дубай, Стамбул и крупнейшие хабы Китая и Европы. Менеджер подбирает лучший маршрут, оформляет авианакладную и организует забор груза, экспортное оформление и доставку в пункте назначения.\n\nДанные рейса и статус груза мы сообщаем на каждом этапе. Также перевозим опасные, температурные и негабаритные грузы. Обычный срок доставки — 1–5 дней.",
                    'uz' => "Toshkent, Dubay, Istanbul hamda Xitoy va Yevropaning yirik xablari orqali hamkor aviakompaniyalarda joy band qilamiz. Menejer eng yaxshi yoʻnalishni tanlaydi, aviayuk xatini rasmiylashtiradi, yukni olib ketish, eksport rasmiylashtiruvi va manzilda yetkazishni tashkil qiladi.\n\nReys maʼlumotlari va yuk holatini har bir bosqichda maʼlum qilamiz. Xavfli, harorat rejimidagi va katta gabaritli yuklarni ham tashiymiz. Odatiy yetkazish muddati — 1–5 kun.",
                ],
                'facts' => [
                    [
                        'label' => [
                            'en' => 'Transit time',
                            'ru' => 'Срок доставки',
                            'uz' => 'Yetkazish muddati',
                        ],
                        'value' => [
                            'en' => '1–5 days',
                            'ru' => '1–5 дней',
                            'uz' => '1–5 kun',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Coverage',
                            'ru' => 'География',
                            'uz' => 'Qamrov',
                        ],
                        'value' => [
                            'en' => 'Worldwide',
                            'ru' => 'Весь мир',
                            'uz' => 'Butun dunyo',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Formats',
                            'ru' => 'Форматы',
                            'uz' => 'Formatlar',
                        ],
                        'value' => [
                            'en' => 'General · Express · Charter',
                            'ru' => 'Генеральный · Экспресс · Чартер',
                            'uz' => 'Umumiy · Ekspress · Charter',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Tracking',
                            'ru' => 'Отслеживание',
                            'uz' => 'Kuzatish',
                        ],
                        'value' => [
                            'en' => 'Flight status, 24/7',
                            'ru' => 'Статус рейса, 24/7',
                            'uz' => 'Reys holati, 24/7',
                        ],
                    ],
                ],
                'advantages_heading' => [
                    'en' => "Why ship by air\nwith EGS.",
                    'ru' => "Почему авиаперевозки\nс EGS.",
                    'uz' => "Nega havo tashuvi\nEGS bilan.",
                ],
                'advantages_intro' => [
                    'en' => 'Six reasons companies choose us for their urgent and valuable cargo.',
                    'ru' => 'Шесть причин, по которым нам доверяют срочные и ценные грузы.',
                    'uz' => 'Shoshilinch va qimmatbaho yuklar uchun bizni tanlashlarining olti sababi.',
                ],
                'advantages' => [
                    [
                        'icon' => 'bolt',
                        'text' => [
                            'en' => 'Direct and connecting flights from the main hubs of Asia, Europe and the Middle East.',
                            'ru' => 'Прямые и стыковочные рейсы из главных хабов Азии, Европы и Ближнего Востока.',
                            'uz' => 'Osiyo, Yevropa va Yaqin Sharqning asosiy xablaridan toʻgʻridan-toʻgʻri va ulanuvchi reyslar.',
                        ],
                        'title' => [
                            'en' => 'Fast delivery',
                            'ru' => 'Быстрая доставка',
                            'uz' => 'Tez yetkazish',
                        ],
                    ],
                    [
                        'icon' => 'shield-check',
                        'text' => [
                            'en' => 'Allocations with partner airlines keep space available in peak season.',
                            'ru' => 'Квоты у партнёрских авиакомпаний сохраняют места даже в высокий сезон.',
                            'uz' => 'Hamkor aviakompaniyalardagi kvotalar mavsum avjida ham joyni saqlaydi.',
                        ],
                        'title' => [
                            'en' => 'Guaranteed space',
                            'ru' => 'Гарантированные места',
                            'uz' => 'Kafolatlangan joy',
                        ],
                    ],
                    [
                        'icon' => 'map-pin',
                        'text' => [
                            'en' => 'Flight details and cargo status from your manager 24/7.',
                            'ru' => 'Данные рейса и статус груза от вашего менеджера 24/7.',
                            'uz' => 'Reys maʼlumotlari va yuk holati menejeringizdan 24/7.',
                        ],
                        'title' => [
                            'en' => 'Shipment tracking',
                            'ru' => 'Отслеживание груза',
                            'uz' => 'Yukni kuzatish',
                        ],
                    ],
                    [
                        'icon' => 'document',
                        'text' => [
                            'en' => 'Air waybills, export declarations and certificates prepared by our team.',
                            'ru' => 'Авианакладные, экспортные декларации и сертификаты готовит наша команда.',
                            'uz' => 'Aviayuk xatlari, eksport deklaratsiyalari va sertifikatlarni jamoamiz tayyorlaydi.',
                        ],
                        'title' => [
                            'en' => 'Help with documents',
                            'ru' => 'Помощь с документами',
                            'uz' => 'Hujjatlar boʻyicha yordam',
                        ],
                    ],
                    [
                        'icon' => 'sliders',
                        'text' => [
                            'en' => 'Dangerous goods, perishables and temperature-controlled shipments.',
                            'ru' => 'Опасные, скоропортящиеся и температурные грузы.',
                            'uz' => 'Xavfli, tez buziladigan va harorat nazoratidagi yuklar.',
                        ],
                        'title' => [
                            'en' => 'Special cargo',
                            'ru' => 'Особые грузы',
                            'uz' => 'Maxsus yuklar',
                        ],
                    ],
                    [
                        'icon' => 'tag',
                        'text' => [
                            'en' => 'One quote that includes airport fees, fuel and security surcharges.',
                            'ru' => 'Одна цена, в которую входят аэропортовые сборы, топливные и охранные надбавки.',
                            'uz' => 'Aeroport yigʻimlari, yoqilgʻi va xavfsizlik ustamalari kiritilgan bitta narx.',
                        ],
                        'title' => [
                            'en' => 'Transparent pricing',
                            'ru' => 'Прозрачные цены',
                            'uz' => 'Shaffof narxlar',
                        ],
                    ],
                ],
                'quote_heading' => [
                    'en' => 'Get an air freight quote within 2 working hours.',
                    'ru' => 'Расчёт авиаперевозки за 2 рабочих часа.',
                    'uz' => 'Havo tashuvi narxini 2 ish soatida oling.',
                ],
                'image' => $this->storeImage('news-shipping.jpg', 'solutions'),
                'sort_order' => 1,
                'show_on_home' => true,
            ],
            [
                'title' => [
                    'en' => 'Ocean Freight',
                    'ru' => 'Морские перевозки',
                    'uz' => 'Dengiz tashuvi',
                ],
                'slug' => 'ocean-freight',
                'icon' => FeatureIcon::Ship,
                'description' => [
                    'en' => 'Cost-effective FCL and LCL sea freight through major ports, with door-to-door options.',
                    'ru' => 'Выгодные морские перевозки FCL и LCL через крупные порты, включая доставку «от двери до двери».',
                    'uz' => 'Yirik portlar orqali tejamkor FCL va LCL dengiz tashuvi, «eshikdan eshikkacha» variantlari bilan.',
                ],
                'summary' => [
                    'en' => 'FCL and LCL shipping via ports in China, Turkey, Georgia, the UAE, Iran and the Baltics, with inland delivery to your warehouse.',
                    'ru' => 'FCL- и LCL-перевозки через порты Китая, Турции, Грузии, ОАЭ, Ирана и Балтии с доставкой до вашего склада.',
                    'uz' => 'Xitoy, Turkiya, Gruziya, BAA, Eron va Boltiqboʻyi portlari orqali FCL va LCL tashuvlari, omboringizgacha yetkazish bilan.',
                ],
                'intro' => [
                    'en' => 'FCL and LCL sea freight through the ports of China, Turkey, Georgia, the UAE, Iran and the Baltics — with inland delivery to your warehouse.',
                    'ru' => 'Морские перевозки FCL и LCL через порты Китая, Турции, Грузии, ОАЭ, Ирана и Балтии — с доставкой до вашего склада.',
                    'uz' => 'Xitoy, Turkiya, Gruziya, BAA, Eron va Boltiqboʻyi portlari orqali FCL va LCL dengiz tashuvi — omboringizgacha yetkazish bilan.',
                ],
                'transit_time' => [
                    'en' => '30–45 days',
                    'ru' => '30–45 дней',
                    'uz' => '30–45 kun',
                ],
                'best_for' => [
                    'en' => 'Large volumes at low cost',
                    'ru' => 'Большие объёмы недорого',
                    'uz' => 'Katta hajmlar arzon narxda',
                ],
                'overview_heading' => [
                    'en' => 'Sea freight is the most cost-effective way to move large volumes over long distances.',
                    'ru' => 'Морская перевозка — самый выгодный способ доставить большие объёмы на дальние расстояния.',
                    'uz' => 'Dengiz tashuvi — katta hajmlarni uzoq masofaga yetkazishning eng tejamkor usuli.',
                ],
                'overview_body' => [
                    'en' => "We ship full containers (FCL) and groupage cargo (LCL) via Shanghai, Ningbo, Jebel Ali, Mersin and other major ports, then deliver inland by rail or road. One manager books the vessel, issues the bill of lading and coordinates port and customs formalities.\n\nYour manager keeps you posted on the vessel and every port stage. Typical door-to-door transit time is 25–45 days depending on the route.",
                    'ru' => "Мы отправляем полные контейнеры (FCL) и сборные грузы (LCL) через Шанхай, Нинбо, Джебель-Али, Мерсин и другие крупные порты, а затем доставляем их вглубь материка по железной дороге или автотранспортом. Один менеджер бронирует судно, оформляет коносамент и координирует портовые и таможенные формальности.\n\nО движении судна и каждом этапе в порту вам сообщает менеджер. Обычный срок доставки от двери до двери — 25–45 дней в зависимости от маршрута.",
                    'uz' => "Toʻliq konteynerlar (FCL) va yigʻma yuklarni (LCL) Shanxay, Ningbo, Jabal Ali, Mersin va boshqa yirik portlar orqali joʻnatamiz, soʻngra ularni temir yoʻl yoki avtomobil orqali materik ichkarisiga yetkazamiz. Bitta menejer kemani band qiladi, konosamentni rasmiylashtiradi va port hamda bojxona tartiblarini muvofiqlashtiradi.\n\nKema harakati va portdagi har bir bosqich haqida menejer xabar beradi. Eshikdan eshikkacha odatiy muddat — yoʻnalishga qarab 25–45 kun.",
                ],
                'facts' => [
                    [
                        'label' => [
                            'en' => 'Transit time',
                            'ru' => 'Срок доставки',
                            'uz' => 'Yetkazish muddati',
                        ],
                        'value' => [
                            'en' => '30–45 days',
                            'ru' => '30–45 дней',
                            'uz' => '30–45 kun',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Ports',
                            'ru' => 'Порты',
                            'uz' => 'Portlar',
                        ],
                        'value' => [
                            'en' => 'China · Turkey · Georgia · UAE · Iran · Baltics',
                            'ru' => 'Китай · Турция · Грузия · ОАЭ · Иран · Балтия',
                            'uz' => 'Xitoy · Turkiya · Gruziya · BAA · Eron · Boltiqboʻyi',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Formats',
                            'ru' => 'Форматы',
                            'uz' => 'Formatlar',
                        ],
                        'value' => [
                            'en' => 'FCL · LCL · Reefer',
                            'ru' => 'FCL · LCL · Рефконтейнер',
                            'uz' => 'FCL · LCL · Refkonteyner',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Tracking',
                            'ru' => 'Отслеживание',
                            'uz' => 'Kuzatish',
                        ],
                        'value' => [
                            'en' => 'Vessel & port status',
                            'ru' => 'Статус судна и порта',
                            'uz' => 'Kema va port holati',
                        ],
                    ],
                ],
                'advantages_heading' => [
                    'en' => "Why ship by sea\nwith EGS.",
                    'ru' => "Почему морские перевозки\nс EGS.",
                    'uz' => "Nega dengiz tashuvi\nEGS bilan.",
                ],
                'advantages_intro' => [
                    'en' => 'Six reasons companies trust us with their containers.',
                    'ru' => 'Шесть причин, по которым нам доверяют контейнерные перевозки.',
                    'uz' => 'Konteyner tashuvlarini bizga ishonib topshirishlarining olti sababi.',
                ],
                'advantages' => [
                    [
                        'icon' => 'tag',
                        'text' => [
                            'en' => 'The best price for heavy and bulky cargo on long routes.',
                            'ru' => 'Лучшая цена для тяжёлых и объёмных грузов на дальних маршрутах.',
                            'uz' => 'Uzoq yoʻnalishlarda ogʻir va hajmli yuklar uchun eng yaxshi narx.',
                        ],
                        'title' => [
                            'en' => 'Low cost per ton',
                            'ru' => 'Низкая цена за тонну',
                            'uz' => 'Tonnasiga arzon narx',
                        ],
                    ],
                    [
                        'icon' => 'route',
                        'text' => [
                            'en' => 'Port handling, inland transport and delivery to your warehouse in one quote.',
                            'ru' => 'Портовая обработка, доставка вглубь материка и до склада — в одной цене.',
                            'uz' => 'Portdagi ishlov, ichki tashuv va omborgacha yetkazish — bitta narxda.',
                        ],
                        'title' => [
                            'en' => 'Door-to-door delivery',
                            'ru' => 'От двери до двери',
                            'uz' => 'Eshikdan eshikkacha',
                        ],
                    ],
                    [
                        'icon' => 'map-pin',
                        'text' => [
                            'en' => 'Vessel position and port stages — your manager keeps you posted.',
                            'ru' => 'Позиция судна и этапы в порту — менеджер держит вас в курсе.',
                            'uz' => 'Kema joylashuvi va portdagi bosqichlar — menejer sizni xabardor qilib turadi.',
                        ],
                        'title' => [
                            'en' => 'Vessel tracking',
                            'ru' => 'Отслеживание судна',
                            'uz' => 'Kemani kuzatish',
                        ],
                    ],
                    [
                        'icon' => 'document',
                        'text' => [
                            'en' => 'Bills of lading, certificates and customs declarations prepared for you.',
                            'ru' => 'Коносаменты, сертификаты и таможенные декларации мы готовим за вас.',
                            'uz' => 'Konosamentlar, sertifikatlar va bojxona deklaratsiyalarini siz uchun tayyorlaymiz.',
                        ],
                        'title' => [
                            'en' => 'Help with documents',
                            'ru' => 'Помощь с документами',
                            'uz' => 'Hujjatlar boʻyicha yordam',
                        ],
                    ],
                    [
                        'icon' => 'sliders',
                        'text' => [
                            'en' => 'Full containers, consolidated cargo and refrigerated containers.',
                            'ru' => 'Полные контейнеры, сборные грузы и рефконтейнеры.',
                            'uz' => 'Toʻliq konteynerlar, yigʻma yuklar va refkonteynerlar.',
                        ],
                        'title' => [
                            'en' => 'Flexible formats',
                            'ru' => 'Гибкие форматы',
                            'uz' => 'Moslashuvchan formatlar',
                        ],
                    ],
                    [
                        'icon' => 'shield-check',
                        'text' => [
                            'en' => 'Contracts with leading lines and agents at every major port.',
                            'ru' => 'Договоры с ведущими линиями и агентами в каждом крупном порту.',
                            'uz' => 'Yetakchi liniyalar va har bir yirik portdagi agentlar bilan shartnomalar.',
                        ],
                        'title' => [
                            'en' => 'Reliable partners',
                            'ru' => 'Надёжные партнёры',
                            'uz' => 'Ishonchli hamkorlar',
                        ],
                    ],
                ],
                'quote_heading' => [
                    'en' => 'Get a sea freight quote within 2 working hours.',
                    'ru' => 'Расчёт морской перевозки за 2 рабочих часа.',
                    'uz' => 'Dengiz tashuvi narxini 2 ish soatida oling.',
                ],
                'image' => $this->storeImage('advantage-experience.jpg', 'solutions'),
                'sort_order' => 2,
                'show_on_home' => true,
            ],
            [
                'title' => [
                    'en' => 'Rail Freight',
                    'ru' => 'Железнодорожные перевозки',
                    'uz' => 'Temir yoʻl tashuvi',
                ],
                'slug' => 'rail-freight',
                'icon' => FeatureIcon::Train,
                'description' => [
                    'en' => 'Reliable rail connections between Asia and Europe — a balance of speed and cost for heavy cargo.',
                    'ru' => 'Надёжное железнодорожное сообщение между Азией и Европой — баланс скорости и стоимости для тяжёлых грузов.',
                    'uz' => 'Osiyo va Yevropa oʻrtasida ishonchli temir yoʻl aloqasi — ogʻir yuklar uchun tezlik va narx muvozanati.',
                ],
                'summary' => [
                    'en' => 'Container and wagon transport along the China–Central Asia–Europe corridor.',
                    'ru' => 'Контейнерные и вагонные перевозки по коридору Китай — Центральная Азия — Европа.',
                    'uz' => 'Xitoy — Markaziy Osiyo — Yevropa yoʻlagi boʻylab konteyner va vagon tashuvlari.',
                ],
                'intro' => [
                    'en' => 'Container and wagon transport along the China–Central Asia–Europe corridor — faster than sea, cheaper than air.',
                    'ru' => 'Контейнерные и вагонные перевозки по коридору Китай — Центральная Азия — Европа: быстрее моря и дешевле авиа.',
                    'uz' => 'Xitoy — Markaziy Osiyo — Yevropa yoʻlagi boʻylab konteyner va vagon tashuvlari: dengizdan tez, havodan arzon.',
                ],
                'transit_time' => [
                    'en' => '10–16 days from Russia, 15–25 from China',
                    'ru' => '10–16 дней из России, 15–25 из Китая',
                    'uz' => 'Rossiyadan 10–16, Xitoydan 15–25 kun',
                ],
                'best_for' => [
                    'en' => 'Containers on long routes',
                    'ru' => 'Контейнеры на дальние расстояния',
                    'uz' => 'Uzoq yoʻnalishdagi konteynerlar',
                ],
                'overview_heading' => [
                    'en' => 'Rail links China, Central Asia and Europe — a balance of speed and cost for heavy cargo.',
                    'ru' => 'Железная дорога связывает Китай, Центральную Азию и Европу — баланс скорости и цены для тяжёлых грузов.',
                    'uz' => 'Temir yoʻl Xitoy, Markaziy Osiyo va Yevropani bogʻlaydi — ogʻir yuklar uchun tezlik va narx muvozanati.',
                ],
                'overview_body' => [
                    'en' => "We move containers and wagons via Khorgos, Altynkol and the Middle Corridor, handling gauge changes, transshipment and transit permits. Your manager plans the route, books the platforms and prepares the rail waybill and customs documents.\n\nWe report the station and status of every container along the way. Typical transit time is 12–20 days depending on the route.",
                    'ru' => "Мы перевозим контейнеры и вагоны через Хоргос, Алтынколь и Средний коридор, берём на себя смену колеи, перевалку и транзитные разрешения. Менеджер строит маршрут, бронирует платформы и готовит железнодорожную накладную и таможенные документы.\n\nСтанцию и статус каждого контейнера мы сообщаем на всём пути. Обычный срок доставки — 12–20 дней в зависимости от маршрута.",
                    'uz' => "Konteyner va vagonlarni Xorgos, Oltinkoʻl va Oʻrta yoʻlak orqali tashiymiz, izni almashtirish, qayta yuklash va tranzit ruxsatnomalarini oʻz zimmamizga olamiz. Menejer yoʻnalishni tuzadi, platformalarni band qiladi, temir yoʻl yuk xati va bojxona hujjatlarini tayyorlaydi.\n\nHar bir konteynerning stansiyasi va holatini butun yoʻl davomida maʼlum qilamiz. Odatiy yetkazish muddati — yoʻnalishga qarab 12–20 kun.",
                ],
                'facts' => [
                    [
                        'label' => [
                            'en' => 'Transit time',
                            'ru' => 'Срок доставки',
                            'uz' => 'Yetkazish muddati',
                        ],
                        'value' => [
                            'en' => '10–16 days from Russia, 15–25 from China',
                            'ru' => '10–16 дней из России, 15–25 из Китая',
                            'uz' => 'Rossiyadan 10–16, Xitoydan 15–25 kun',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Corridors',
                            'ru' => 'Коридоры',
                            'uz' => 'Yoʻlaklar',
                        ],
                        'value' => [
                            'en' => 'China · CIS · Europe',
                            'ru' => 'Китай · СНГ · Европа',
                            'uz' => 'Xitoy · MDH · Yevropa',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Formats',
                            'ru' => 'Форматы',
                            'uz' => 'Formatlar',
                        ],
                        'value' => [
                            'en' => 'Wagons · Containers',
                            'ru' => 'Вагоны · Контейнеры',
                            'uz' => 'Vagonlar · Konteynerlar',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Tracking',
                            'ru' => 'Отслеживание',
                            'uz' => 'Kuzatish',
                        ],
                        'value' => [
                            'en' => 'Station updates',
                            'ru' => 'По станциям',
                            'uz' => 'Stansiyalar boʻyicha',
                        ],
                    ],
                ],
                'advantages_heading' => [
                    'en' => "Why ship by rail\nwith EGS.",
                    'ru' => "Почему ж/д перевозки\nс EGS.",
                    'uz' => "Nega temir yoʻl tashuvi\nEGS bilan.",
                ],
                'advantages_intro' => [
                    'en' => 'Six reasons companies move their containers by rail with us.',
                    'ru' => 'Шесть причин, по которым компании везут с нами контейнеры по железной дороге.',
                    'uz' => 'Kompaniyalar konteynerlarini biz bilan temir yoʻl orqali tashishining olti sababi.',
                ],
                'advantages' => [
                    [
                        'icon' => 'clock',
                        'text' => [
                            'en' => 'Regular block trains run on fixed weekly departures.',
                            'ru' => 'Регулярные контейнерные поезда отправляются по фиксированному графику каждую неделю.',
                            'uz' => 'Muntazam konteyner poyezdlari har hafta qatʼiy jadval boʻyicha joʻnaydi.',
                        ],
                        'title' => [
                            'en' => 'Predictable schedules',
                            'ru' => 'Предсказуемое расписание',
                            'uz' => 'Aniq jadval',
                        ],
                    ],
                    [
                        'icon' => 'tag',
                        'text' => [
                            'en' => 'Up to twice as fast as sea and far cheaper than air.',
                            'ru' => 'До двух раз быстрее моря и намного дешевле авиа.',
                            'uz' => 'Dengizdan ikki baravargacha tez va havodan ancha arzon.',
                        ],
                        'title' => [
                            'en' => 'Balanced cost',
                            'ru' => 'Оптимальная цена',
                            'uz' => 'Maqbul narx',
                        ],
                    ],
                    [
                        'icon' => 'map-pin',
                        'text' => [
                            'en' => 'Status at every station — from your manager.',
                            'ru' => 'Статус по каждой станции — от вашего менеджера.',
                            'uz' => 'Har bir stansiyadagi holat — menejeringizdan.',
                        ],
                        'title' => [
                            'en' => 'Container tracking',
                            'ru' => 'Отслеживание контейнеров',
                            'uz' => 'Konteynerlarni kuzatish',
                        ],
                    ],
                    [
                        'icon' => 'document',
                        'text' => [
                            'en' => 'Railway bills, transit permits and customs declarations handled for you.',
                            'ru' => 'Ж/д накладные, транзитные разрешения и таможенные декларации — на нас.',
                            'uz' => 'Temir yoʻl yuk xatlari, tranzit ruxsatnomalari va bojxona deklaratsiyalari — bizning zimmamizda.',
                        ],
                        'title' => [
                            'en' => 'Help with documents',
                            'ru' => 'Помощь с документами',
                            'uz' => 'Hujjatlar boʻyicha yordam',
                        ],
                    ],
                    [
                        'icon' => 'package',
                        'text' => [
                            'en' => 'Wagons and platforms for machinery, metal and building materials.',
                            'ru' => 'Вагоны и платформы для техники, металла и стройматериалов.',
                            'uz' => 'Texnika, metall va qurilish materiallari uchun vagon va platformalar.',
                        ],
                        'title' => [
                            'en' => 'Heavy and bulky cargo',
                            'ru' => 'Тяжёлые и объёмные грузы',
                            'uz' => 'Ogʻir va hajmli yuklar',
                        ],
                    ],
                    [
                        'icon' => 'globe',
                        'text' => [
                            'en' => 'Rail produces far less CO2 per ton than road or air transport.',
                            'ru' => 'Железная дорога даёт намного меньше CO2 на тонну, чем авто- и авиатранспорт.',
                            'uz' => 'Temir yoʻl har bir tonnaga avtomobil va havo transportiga qaraganda ancha kam CO2 chiqaradi.',
                        ],
                        'title' => [
                            'en' => 'Lower emissions',
                            'ru' => 'Меньше выбросов',
                            'uz' => 'Kamroq chiqindi',
                        ],
                    ],
                ],
                'quote_heading' => [
                    'en' => 'Get a rail freight quote within 2 working hours.',
                    'ru' => 'Расчёт ж/д перевозки за 2 рабочих часа.',
                    'uz' => 'Temir yoʻl tashuvi narxini 2 ish soatida oling.',
                ],
                'image' => $this->storeImage('news-central-asia.jpg', 'solutions'),
                'sort_order' => 3,
                'show_on_home' => true,
            ],
            [
                'title' => [
                    'en' => 'Multimodal Logistics',
                    'ru' => 'Мультимодальная логистика',
                    'uz' => 'Multimodal logistika',
                ],
                'slug' => 'multimodal-logistics',
                'icon' => FeatureIcon::Layers,
                'description' => [
                    'en' => 'Combined road, rail, sea and air routes planned as one journey, with a single point of contact.',
                    'ru' => 'Комбинированные маршруты — авто, ж/д, море и авиа — как единая перевозка с одним контактным лицом.',
                    'uz' => 'Avtomobil, temir yoʻl, dengiz va havo yoʻnalishlari yagona tashuv sifatida, bitta masʼul shaxs bilan.',
                ],
                'summary' => [
                    'en' => 'Road, rail, sea and air in one route — one contract, one manager and one price.',
                    'ru' => 'Авто, ж/д, море и авиа в одном маршруте — один договор, один менеджер и одна цена.',
                    'uz' => 'Avtomobil, temir yoʻl, dengiz va havo bitta yoʻnalishda — bitta shartnoma, bitta menejer va bitta narx.',
                ],
                'intro' => [
                    'en' => 'Combined road, rail, sea and air routes handled as a single shipment with one point of contact.',
                    'ru' => 'Комбинированные маршруты из авто-, ж/д, морских и авиаперевозок — как единая перевозка с одним контактным лицом.',
                    'uz' => 'Avtomobil, temir yoʻl, dengiz va havo tashishlaridan iborat kombinatsiyalangan yoʻnalishlar — bitta aloqa shaxsi bilan yagona tashish sifatida.',
                ],
                'transit_time' => [
                    'en' => '12–45 days',
                    'ru' => '12–45 дней',
                    'uz' => '12–45 kun',
                ],
                'best_for' => [
                    'en' => 'Complex and long-haul routes',
                    'ru' => 'Сложные и дальние маршруты',
                    'uz' => 'Murakkab va uzoq yoʻnalishlar',
                ],
                'overview_heading' => [
                    'en' => 'When one mode of transport is not enough, we combine several into one route.',
                    'ru' => 'Когда одного вида транспорта мало, мы соединяем несколько в один маршрут.',
                    'uz' => 'Bitta transport turi yetmaganda, bir nechtasini bitta yoʻnalishga birlashtiramiz.',
                ],
                'overview_body' => [
                    'en' => "We combine road, rail, sea and air transport to find the best balance of time and cost. For example, a container from China travels by rail to a terminal and then by truck to your warehouse.\n\nYour manager plans the whole route, books transport for every leg, arranges transshipment and prepares documents for every border. The cargo is tracked in real time in our Zanjeer system. Typical transit time is 7–30 days depending on the route.",
                    'ru' => "Мы комбинируем авто-, ж/д, морские и авиаперевозки, чтобы найти лучший баланс сроков и стоимости. Например, контейнер из Китая идёт по железной дороге до терминала, а дальше — автотранспортом до вашего склада.\n\nМенеджер планирует весь маршрут, бронирует транспорт на каждом участке, организует перевалку и готовит документы для всех границ. Груз отслеживается в реальном времени в нашей системе Zanjeer. Обычный срок доставки — 7–30 дней в зависимости от маршрута.",
                    'uz' => "Muddat va narxning eng yaxshi muvozanatini topish uchun avtomobil, temir yoʻl, dengiz va havo tashishlarini birlashtiramiz. Masalan, Xitoydan konteyner terminalgacha temir yoʻl orqali, keyin esa omboringizgacha avtomobilda yetkaziladi.\n\nMenejer butun yoʻnalishni rejalashtiradi, har bir qism uchun transportni band qiladi, qayta yuklashni tashkil qiladi va barcha chegaralar uchun hujjatlarni tayyorlaydi. Yuk oʻzimizning Zanjeer tizimida real vaqtda kuzatiladi. Odatiy yetkazish muddati — yoʻnalishga qarab 7–30 kun.",
                ],
                'facts' => [
                    [
                        'label' => [
                            'en' => 'Transit time',
                            'ru' => 'Срок доставки',
                            'uz' => 'Yetkazish muddati',
                        ],
                        'value' => [
                            'en' => '12–45 days',
                            'ru' => '12–45 дней',
                            'uz' => '12–45 kun',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Coverage',
                            'ru' => 'География',
                            'uz' => 'Qamrov',
                        ],
                        'value' => [
                            'en' => 'Worldwide',
                            'ru' => 'Весь мир',
                            'uz' => 'Butun dunyo',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Formats',
                            'ru' => 'Форматы',
                            'uz' => 'Formatlar',
                        ],
                        'value' => [
                            'en' => 'FCL · FTL · LTL',
                            'ru' => 'FCL · FTL · LTL',
                            'uz' => 'FCL · FTL · LTL',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Tracking',
                            'ru' => 'Отслеживание',
                            'uz' => 'Kuzatish',
                        ],
                        'value' => [
                            'en' => 'Every leg',
                            'ru' => 'На каждом участке',
                            'uz' => 'Har bir qismda',
                        ],
                    ],
                ],
                'advantages_heading' => [
                    'en' => "Why multimodal\nwith EGS.",
                    'ru' => "Почему мультимодальные\nперевозки с EGS.",
                    'uz' => "Nega multimodal\ntashishlar EGS bilan.",
                ],
                'advantages_intro' => [
                    'en' => 'Six reasons to trust us with complex routes.',
                    'ru' => 'Шесть причин доверить нам сложные маршруты.',
                    'uz' => 'Murakkab yoʻnalishlarni bizga ishonib topshirish uchun oltita sabab.',
                ],
                'advantages' => [
                    [
                        'icon' => 'bolt',
                        'text' => [
                            'en' => 'One contract and one manager for the whole route, however many modes it uses.',
                            'ru' => 'Один договор и один менеджер на весь маршрут, сколько бы видов транспорта в нём ни было.',
                            'uz' => 'Yoʻnalishda nechta transport turi boʻlmasin — butun yoʻl uchun bitta shartnoma va bitta menejer.',
                        ],
                        'title' => [
                            'en' => 'One contract',
                            'ru' => 'Один договор',
                            'uz' => 'Bitta shartnoma',
                        ],
                    ],
                    [
                        'icon' => 'route',
                        'text' => [
                            'en' => 'We combine modes to find the best balance of time and cost.',
                            'ru' => 'Сочетаем виды транспорта, чтобы найти лучший баланс сроков и стоимости.',
                            'uz' => 'Muddat va narxning eng yaxshi muvozanatini topish uchun transport turlarini birlashtiramiz.',
                        ],
                        'title' => [
                            'en' => 'Optimal price',
                            'ru' => 'Оптимальная цена',
                            'uz' => 'Maqbul narx',
                        ],
                    ],
                    [
                        'icon' => 'map-pin',
                        'text' => [
                            'en' => 'Cargo status on every leg and at every transshipment.',
                            'ru' => 'Статус груза на каждом участке и при каждой перевалке.',
                            'uz' => 'Har bir qismda va har bir qayta yuklashda yuk holati.',
                        ],
                        'title' => [
                            'en' => 'Tracking end to end',
                            'ru' => 'Отслеживание на всём пути',
                            'uz' => 'Butun yoʻl davomida kuzatish',
                        ],
                    ],
                    [
                        'icon' => 'document',
                        'text' => [
                            'en' => 'We prepare transport and customs documents for every border.',
                            'ru' => 'Транспортные и таможенные документы для всех границ готовим сами.',
                            'uz' => 'Barcha chegaralar uchun transport va bojxona hujjatlarini oʻzimiz tayyorlaymiz.',
                        ],
                        'title' => [
                            'en' => 'Help with documents',
                            'ru' => 'Помощь с документами',
                            'uz' => 'Hujjatlar boʻyicha yordam',
                        ],
                    ],
                    [
                        'icon' => 'sliders',
                        'text' => [
                            'en' => 'If one leg is delayed, we quickly re-route the cargo.',
                            'ru' => 'Если на одном участке задержка, быстро перестраиваем маршрут.',
                            'uz' => 'Bir qismda kechikish boʻlsa, yoʻnalishni tezda oʻzgartiramiz.',
                        ],
                        'title' => [
                            'en' => 'Backup routes',
                            'ru' => 'Запасные маршруты',
                            'uz' => 'Zaxira yoʻnalishlar',
                        ],
                    ],
                    [
                        'icon' => 'tag',
                        'text' => [
                            'en' => 'We supervise handling at terminals and keep your cargo intact.',
                            'ru' => 'Контролируем перегрузку на терминалах и сохранность груза.',
                            'uz' => 'Terminallarda qayta yuklashni va yukning butligini nazorat qilamiz.',
                        ],
                        'title' => [
                            'en' => 'Safe transshipment',
                            'ru' => 'Перевалка без потерь',
                            'uz' => 'Xavfsiz qayta yuklash',
                        ],
                    ],
                ],
                'quote_heading' => [
                    'en' => 'Multimodal quote in 2 working hours.',
                    'ru' => 'Расчёт мультимодальной перевозки за 2 рабочих часа.',
                    'uz' => 'Multimodal tashish hisobi 2 ish soatida.',
                ],
                'image' => $this->storeImage('quote-truck.jpg', 'solutions'),
                'sort_order' => 4,
                'show_on_home' => true,
            ],
            [
                'title' => [
                    'en' => 'Courier Delivery',
                    'ru' => 'Курьерская доставка',
                    'uz' => 'Kuryerlik yetkazish',
                ],
                'slug' => 'courier-delivery',
                'icon' => FeatureIcon::Package,
                'description' => [
                    'en' => 'Documents, samples and small parcels delivered fast — locally and internationally.',
                    'ru' => 'Быстрая доставка документов, образцов и небольших посылок — по стране и за рубеж.',
                    'uz' => 'Hujjatlar, namunalar va kichik posilkalarni tez yetkazish — mamlakat ichida va xorijga.',
                ],
                'summary' => [
                    'en' => 'Documents, samples and small parcels delivered fast — locally and internationally.',
                    'ru' => 'Быстрая доставка документов, образцов и небольших посылок — по стране и за рубеж.',
                    'uz' => 'Hujjatlar, namunalar va kichik posilkalarni tez yetkazish — mamlakat ichida va xorijga.',
                ],
                'intro' => [
                    'en' => 'Documents, samples and small parcels delivered fast — across the city, the country or the world.',
                    'ru' => 'Быстрая доставка документов, образцов и небольших посылок — по городу, стране и миру.',
                    'uz' => 'Hujjatlar, namunalar va kichik posilkalarni tez yetkazish — shahar, mamlakat va dunyo boʻylab.',
                ],
                'transit_time' => [
                    'en' => '1–3 days',
                    'ru' => '1–3 дня',
                    'uz' => '1–3 kun',
                ],
                'best_for' => [
                    'en' => 'Documents & small parcels',
                    'ru' => 'Документы и небольшие посылки',
                    'uz' => 'Hujjatlar va kichik posilkalar',
                ],
                'overview_heading' => [
                    'en' => 'Small shipments deserve the same care — and they usually need to arrive tomorrow.',
                    'ru' => 'Небольшие отправления заслуживают такой же заботы — и обычно нужны уже завтра.',
                    'uz' => 'Kichik joʻnatmalar ham xuddi shunday eʼtiborga loyiq — va odatda ertagayoq kerak boʻladi.',
                ],
                'overview_body' => [
                    'en' => "We collect documents, samples and parcels from your office and deliver them across Uzbekistan the same or the next day, and abroad through our partner express networks. Every parcel gets a tracking number and a confirmed recipient.\n\nCourier delivery works well together with our freight services — for example to send original documents ahead of a shipment. Typical transit time is 1–3 days.",
                    'ru' => "Мы забираем документы, образцы и посылки из вашего офиса и доставляем их по Узбекистану в тот же или на следующий день, а за рубеж — через партнёрские экспресс-сети. У каждой посылки есть трек-номер и подтверждённый получатель.\n\nКурьерская доставка хорошо дополняет грузовые перевозки — например, чтобы отправить оригиналы документов раньше груза. Обычный срок — 1–3 дня.",
                    'uz' => "Hujjatlar, namunalar va posilkalarni ofisingizdan olib, Oʻzbekiston boʻylab shu kuni yoki ertasiga, xorijga esa hamkor ekspress tarmoqlar orqali yetkazamiz. Har bir posilkaning trek-raqami va tasdiqlangan qabul qiluvchisi bor.\n\nKuryerlik yetkazish yuk tashish xizmatlarimizni yaxshi toʻldiradi — masalan, hujjatlar asl nusxalarini yukdan oldin yuborish uchun. Odatiy muddat 1–3 kun.",
                ],
                'facts' => [
                    [
                        'label' => [
                            'en' => 'Transit time',
                            'ru' => 'Срок доставки',
                            'uz' => 'Yetkazish muddati',
                        ],
                        'value' => [
                            'en' => '1–3 days',
                            'ru' => '1–3 дня',
                            'uz' => '1–3 kun',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Coverage',
                            'ru' => 'География',
                            'uz' => 'Qamrov',
                        ],
                        'value' => [
                            'en' => '200+ countries',
                            'ru' => '200+ стран',
                            'uz' => '200+ davlat',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Formats',
                            'ru' => 'Форматы',
                            'uz' => 'Formatlar',
                        ],
                        'value' => [
                            'en' => 'Documents · Parcels',
                            'ru' => 'Документы · Посылки',
                            'uz' => 'Hujjatlar · Posilkalar',
                        ],
                    ],
                    [
                        'label' => [
                            'en' => 'Tracking',
                            'ru' => 'Отслеживание',
                            'uz' => 'Kuzatish',
                        ],
                        'value' => [
                            'en' => 'Tracking number',
                            'ru' => 'Трек-номер',
                            'uz' => 'Trek-raqam',
                        ],
                    ],
                ],
                'advantages_heading' => [
                    'en' => "Why send parcels\nwith EGS.",
                    'ru' => "Почему отправлять\nпосылки с EGS.",
                    'uz' => "Nega posilkalarni\nEGS bilan yuborish kerak.",
                ],
                'advantages_intro' => [
                    'en' => 'Six reasons companies trust us with their documents and parcels.',
                    'ru' => 'Шесть причин, по которым нам доверяют документы и посылки.',
                    'uz' => 'Hujjat va posilkalarni bizga ishonib topshirishlarining olti sababi.',
                ],
                'advantages' => [
                    [
                        'icon' => 'bolt',
                        'text' => [
                            'en' => 'We collect from your office on the day you call.',
                            'ru' => 'Заберём отправление из офиса в день звонка.',
                            'uz' => 'Qoʻngʻiroq qilgan kuningiz joʻnatmani ofisdan olib ketamiz.',
                        ],
                        'title' => [
                            'en' => 'Same-day pickup',
                            'ru' => 'Забор в день обращения',
                            'uz' => 'Murojaat kuni olib ketish',
                        ],
                    ],
                    [
                        'icon' => 'route',
                        'text' => [
                            'en' => 'From your desk to the recipient’s hands, locally and abroad.',
                            'ru' => 'От вашего стола до рук получателя — по стране и за рубежом.',
                            'uz' => 'Stolingizdan qabul qiluvchining qoʻliga qadar — mamlakat ichida va xorijda.',
                        ],
                        'title' => [
                            'en' => 'Door to door',
                            'ru' => 'От двери до двери',
                            'uz' => 'Eshikdan eshikkacha',
                        ],
                    ],
                    [
                        'icon' => 'map-pin',
                        'text' => [
                            'en' => 'A tracking number and status updates for every parcel.',
                            'ru' => 'Трек-номер и статусы для каждой посылки.',
                            'uz' => 'Har bir posilka uchun trek-raqam va holatlar.',
                        ],
                        'title' => [
                            'en' => 'Parcel tracking',
                            'ru' => 'Отслеживание посылок',
                            'uz' => 'Posilkani kuzatish',
                        ],
                    ],
                    [
                        'icon' => 'document',
                        'text' => [
                            'en' => 'Invoices and declarations for international parcels prepared for you.',
                            'ru' => 'Инвойсы и декларации для международных посылок подготовим за вас.',
                            'uz' => 'Xalqaro posilkalar uchun invoys va deklaratsiyalarni siz uchun tayyorlaymiz.',
                        ],
                        'title' => [
                            'en' => 'Customs paperwork',
                            'ru' => 'Таможенные документы',
                            'uz' => 'Bojxona hujjatlari',
                        ],
                    ],
                    [
                        'icon' => 'shield-check',
                        'text' => [
                            'en' => 'Secure packaging for documents, samples and fragile items.',
                            'ru' => 'Надёжная упаковка для документов, образцов и хрупких вещей.',
                            'uz' => 'Hujjatlar, namunalar va moʻrt buyumlar uchun ishonchli qadoq.',
                        ],
                        'title' => [
                            'en' => 'Careful handling',
                            'ru' => 'Бережная доставка',
                            'uz' => 'Ehtiyotkor yetkazish',
                        ],
                    ],
                    [
                        'icon' => 'tag',
                        'text' => [
                            'en' => 'Fixed rates by weight and destination, with no surprises.',
                            'ru' => 'Фиксированные тарифы по весу и направлению, без сюрпризов.',
                            'uz' => 'Ogʻirlik va yoʻnalish boʻyicha qatʼiy tariflar, kutilmagan holatlarsiz.',
                        ],
                        'title' => [
                            'en' => 'Clear pricing',
                            'ru' => 'Понятные тарифы',
                            'uz' => 'Tushunarli tariflar',
                        ],
                    ],
                ],
                'quote_heading' => [
                    'en' => 'Get a courier delivery quote within 2 working hours.',
                    'ru' => 'Расчёт курьерской доставки за 2 рабочих часа.',
                    'uz' => 'Kuryerlik yetkazish narxini 2 ish soatida oling.',
                ],
                'image' => $this->storeImage('news-trade-routes.jpg', 'solutions'),
                'sort_order' => 5,
                'show_on_home' => false,
            ],
        ];
    }

    /**
     * The client logos of the "Trusted brands" strip, key clients first: name => [logo file slug, website].
     *
     * @return list<array<string, mixed>>
     */
    protected function brands(): array
    {
        $brands = [
            'Dafna' => ['dafna', 'https://dafna.uz'],
            'Pepsi' => ['pepsi', 'https://www.pepsi.com'],
            'Nestlé' => ['nestle', 'https://www.nestle.com'],
            'Natakhtari' => ['natakhtari', 'https://natakhtari.ge'],
            'Korzinka' => ['korzinka', 'https://korzinka.uz'],
            'Nutrilak' => ['nutrilak', 'https://nutrilak.ru'],
            'Starbucks' => ['starbucks', 'https://www.starbucks.com'],
            'MacCoffee' => ['maccoffee', 'https://maccoffee.com'],
            'Roshen' => ['roshen', 'https://roshen.com'],
            'M Cosmetic' => ['m-cosmetic', 'https://www.mcosmetic.uz'],
            'Bloom' => ['bloom', 'https://bloombeauty.uz'],
            'General Motors' => ['general-motors', 'https://www.gm.com'],
            'Agromir' => ['agromir', 'http://agromir.uz'],
            'Wilo' => ['wilo', 'https://wilo.com'],
            'L’Oréal' => ['loreal', 'https://www.loreal.com'],
            'OSQ Group' => ['osq-group', 'https://www.osqgroup.uz'],
            'TSL Chemicals' => ['tsl-chemicals', 'https://tsl.uz'],
            'Eligita' => ['eligita', 'https://eligita.com'],
            'Gloria Jean’s Coffees' => ['gloria-jeans', 'https://www.gloriajeanscoffees.com'],
            'Basalt Uzbekistan' => ['basalt-uzbekistan', 'https://basaltuzbekistan.com'],
            'Nobel Trade' => ['nobel-trade', 'https://nobeltrade.uz'],
            'Coca-Cola' => ['coca-cola', 'https://www.coca-cola.com'],
            'SamAuto' => ['samauto', 'https://samauto.uz'],
            'Chortoq' => ['chortoq', 'https://chortoq.com'],
            'Baraka Market' => ['baraka-market', 'https://barakamarket.uz'],
            'Bellissimo Pizza' => ['bellissimo-pizza', 'https://bellissimo.uz'],
            'Bella' => ['bella', 'https://bella.pl'],
            'Lay’s' => ['lays', 'https://www.lays.com'],
            'Nokia' => ['nokia', 'https://www.nokia.com'],
            'Amirsoy' => ['amirsoy', 'https://www.amirsoy.com'],
            'Colgate' => ['colgate', 'https://www.colgate.com'],
            'Balton Trading' => ['balton', 'https://www.baltontrading.com'],
            'Artel' => ['artel', 'https://artelelectronics.com'],
            'Qizilqumsement' => ['qizilqumsement', 'https://www.qizilqumsement.uz'],
            'SAG' => ['sag', 'https://www.sag.uz'],
            'Lalaku' => ['lalaku', 'https://lalakuproduction.com'],
        ];

        return $this->ordered(array_map(fn (string $name, array $brand): array => [
            'name' => $name,
            'logo' => $this->storeImage("brand-{$brand[0]}.png", 'brands'),
            'url' => $brand[1],
        ], array_keys($brands), $brands));
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function advantages(): array
    {
        return [
            [
                'title' => [
                    'en' => 'International experience',
                    'ru' => 'Международный опыт',
                    'uz' => 'Xalqaro tajriba',
                ],
                'description' => [
                    'en' => 'Since 2013 we have solved both standard and complex logistics tasks on international routes.',
                    'ru' => 'С 2013 года решаем стандартные и сложные логистические задачи на международных маршрутах.',
                    'uz' => '2013-yildan beri xalqaro yoʻnalishlarda oddiy va murakkab logistika vazifalarini hal qilamiz.',
                ],
                'icon' => AdvantageIcon::Route,
                'image' => $this->storeImage('advantage-experience.jpg', 'advantages'),
                'sort_order' => 0,
            ],
            [
                'title' => [
                    'en' => 'Reliable partner network',
                    'ru' => 'Надёжная сеть партнёров',
                    'uz' => 'Ishonchli hamkorlar tarmogʻi',
                ],
                'description' => [
                    'en' => 'Established relationships with carriers and agents across our operating markets.',
                    'ru' => 'Налаженные отношения с перевозчиками и агентами на всех наших рынках.',
                    'uz' => 'Faoliyat yuritadigan bozorlarimizdagi tashuvchilar va agentlar bilan mustahkam aloqalar.',
                ],
                'icon' => AdvantageIcon::Partner,
                'image' => $this->storeImage('advantage-partners.jpg', 'advantages'),
                'sort_order' => 1,
            ],
            [
                'title' => [
                    'en' => 'End-to-end coordination',
                    'ru' => 'Координация от и до',
                    'uz' => 'Boshidan oxirigacha muvofiqlashtirish',
                ],
                'description' => [
                    'en' => 'Transport, documentation, customs and delivery managed as one connected process.',
                    'ru' => 'Перевозка, документы, таможня и доставка — как единый связанный процесс.',
                    'uz' => 'Tashish, hujjatlar, bojxona va yetkazib berish yagona bogʻlangan jarayon sifatida.',
                ],
                'icon' => AdvantageIcon::Network,
                'image' => $this->storeImage('advantage-coordination.jpg', 'advantages'),
                'sort_order' => 2,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function testimonials(): array
    {
        return [
            [
                'author_name' => 'N. Tulkunov',
                'author_position' => [
                    'en' => 'Logistics and Customs Manager, Nestlé Food',
                    'ru' => 'Менеджер отдела логистики и таможенных процедур, Nestlé Food',
                    'uz' => 'Logistika va bojxona tartib-taomillari boʻlimi menejeri, Nestlé Food',
                ],
                'quote' => [
                    'en' => 'The company has proven to be a professional and responsible partner: prompt feedback, courteous staff, competitive rates and delivery on the agreed dates.',
                    'ru' => 'Компания зарекомендовала себя как профессиональный и ответственный партнёр: оперативная обратная связь, вежливые сотрудники, конкурентоспособные ставки и соблюдение согласованных сроков доставки.',
                    'uz' => 'Kompaniya oʻzini professional va masʼuliyatli hamkor sifatida koʻrsatdi: tezkor aloqa, xushmuomala xodimlar, raqobatbardosh narxlar va kelishilgan yetkazish muddatlariga rioya qilish.',
                ],
                'photo' => null,
                'sort_order' => 0,
            ],
            [
                'author_name' => 'A. Filipovsky',
                'author_position' => [
                    'en' => 'Director, Gorilla Energy',
                    'ru' => 'Директор, Gorilla Energy',
                    'uz' => 'Direktor, Gorilla Energy',
                ],
                'quote' => [
                    'en' => 'When we urgently needed extra transport, EGS Group quickly got to work and provided the trucks we needed. We recommend them as a reliable partner.',
                    'ru' => 'Когда нам срочно понадобился дополнительный транспорт, EGS Group быстро подключилась к работе и обеспечила нужный объём машин. Рекомендуем как надёжного партнёра.',
                    'uz' => 'Bizga shoshilinch qoʻshimcha transport kerak boʻlganda, EGS Group tezda ishga kirishdi va kerakli miqdordagi mashinalarni taqdim etdi. Ishonchli hamkor sifatida tavsiya qilamiz.',
                ],
                'photo' => null,
                'sort_order' => 1,
            ],
            [
                'author_name' => 'Saddam Ashurov',
                'author_position' => [
                    'en' => 'Humo-Impeks, Kokand',
                    'ru' => 'Humo-Impeks, Коканд',
                    'uz' => 'Humo-Impeks, Qoʻqon',
                ],
                'quote' => [
                    'en' => 'Over three years of working together, EGS Group has proven to be a reliable, flexible and highly professional partner: precise timing, perfect cargo safety and quick handling of non-standard tasks.',
                    'ru' => 'За три года совместной работы EGS Group зарекомендовала себя как надёжный, гибкий и высокопрофессиональный партнёр: точные сроки, идеальная сохранность грузов и оперативность в нестандартных задачах.',
                    'uz' => 'Uch yillik hamkorlik davomida EGS Group oʻzini ishonchli, moslashuvchan va yuqori professional hamkor sifatida koʻrsatdi: aniq muddatlar, yuklarning toʻliq saqlanishi va nostandart vazifalarda tezkorlik.',
                ],
                'photo' => null,
                'sort_order' => 2,
            ],
        ];
    }
}
