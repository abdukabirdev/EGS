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
 * Fills the home page with the content from the approved design (EN) and its RU / UZ translations.
 *
 * Safe to run again: settings only receive the keys they are missing, and the demo lists (statistics, solutions, ...)
 * are only completed while their tables hold nothing but demo records (see {@see SeedsSiteContent::seedList()}),
 * so content edited in the admin panel is never overwritten or duplicated.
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
        $this->seedList(Solution::class, $this->ordered($this->solutions()), fn (Solution $solution): string => (string) $solution->slug);
        $this->seedList(Brand::class, $this->ordered($this->brands()), fn (Brand $brand): string => $brand->name);
        $this->seedList(Advantage::class, $this->ordered($this->advantages()), fn (Advantage $advantage): string => $advantage->title['en'] ?? '');
        $this->seedList(Testimonial::class, $this->ordered($this->testimonials()), fn (Testimonial $testimonial): string => $testimonial->author_name);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function settings(): array
    {
        return [
            'hero' => [
                'title' => [
                    'en' => 'Global cargo transportation',
                    'ru' => 'Международные грузоперевозки',
                    'uz' => 'Xalqaro yuk tashish',
                ],
                'text' => [
                    'en' => "Distance, customs, changing routes — logistics is never simple. We've spent 15+ years making it look that way.",
                    'ru' => 'Расстояния, таможня, меняющиеся маршруты — логистика никогда не бывает простой. Мы больше 15 лет делаем так, чтобы она такой казалась.',
                    'uz' => 'Masofa, bojxona, oʻzgaruvchan yoʻnalishlar — logistika hech qachon oddiy emas. Biz 15 yildan beri uni oddiy koʻrinishga keltirib kelmoqdamiz.',
                ],
                'image' => null,
                'video' => $this->storeImage('hero.mp4', 'site'),
            ],
            'about' => [
                'heading' => [
                    'en' => 'EGS connects businesses across Asia, Europe, and the Middle East.',
                    'ru' => 'EGS соединяет бизнес в Азии, Европе и на Ближнем Востоке.',
                    'uz' => 'EGS Osiyo, Yevropa va Yaqin Sharqdagi bizneslarni bogʻlaydi.',
                ],
                'heading_muted' => [
                    'en' => 'From the first document to the final delivery, we make complex logistics feel simple.',
                    'ru' => 'От первого документа до финальной доставки мы делаем сложную логистику простой.',
                    'uz' => 'Birinchi hujjatdan yakuniy yetkazib berishgacha murakkab logistikani oddiy qilamiz.',
                ],
                'body' => [
                    'en' => "Logistics works best when every part of the journey works together. EGS coordinates transport, documentation, customs and delivery through one connected process.\n\nWhether you’re moving a single shipment or managing recurring routes, our team focuses on clarity, reliability and keeping you informed.",
                    'ru' => "Логистика работает лучше всего, когда все этапы пути работают вместе. EGS координирует перевозку, документы, таможню и доставку в рамках одного связанного процесса.\n\nОтправляете ли вы один груз или управляете регулярными маршрутами — наша команда делает ставку на прозрачность, надёжность и постоянную связь с вами.",
                    'uz' => "Logistika yoʻlning har bir bosqichi birgalikda ishlaganda eng yaxshi natija beradi. EGS tashish, hujjatlar, bojxona va yetkazib berishni yagona bogʻlangan jarayon orqali muvofiqlashtiradi.\n\nBitta yuk joʻnatayotgan boʻlsangiz ham, doimiy yoʻnalishlarni boshqarayotgan boʻlsangiz ham, jamoamiz aniqlik, ishonchlilik va sizni doimo xabardor qilishga eʼtibor qaratadi.",
                ],
                'image' => $this->storeImage('about-team.jpg', 'site'),
            ],
            'services' => [
                'heading' => [
                    'en' => 'We move cargo across borders — by road, air, sea and rail.',
                    'ru' => 'Мы перевозим грузы через границы — автомобильным, воздушным, морским и железнодорожным транспортом.',
                    'uz' => 'Biz yuklarni chegaralar orqali tashiymiz — avtomobil, havo, dengiz va temir yoʻl orqali.',
                ],
                'intro_left' => [
                    'en' => 'From local deliveries to complex international routes, we coordinate every stage of the journey — choosing the right transport and keeping your cargo on time.',
                    'ru' => 'От локальных доставок до сложных международных маршрутов — мы координируем каждый этап пути, подбираем подходящий транспорт и доставляем груз вовремя.',
                    'uz' => 'Mahalliy yetkazib berishdan murakkab xalqaro yoʻnalishlargacha — yoʻlning har bir bosqichini muvofiqlashtiramiz, toʻgʻri transportni tanlaymiz va yukingizni oʻz vaqtida yetkazamiz.',
                ],
                'intro_right' => [
                    'en' => 'Whether speed, scale or flexibility matters most, we build the right logistics solution around your shipment and stay involved until it reaches its destination.',
                    'ru' => 'Что бы ни было важнее — скорость, объём или гибкость, мы выстраиваем логистическое решение под ваш груз и сопровождаем его до пункта назначения.',
                    'uz' => 'Tezlik, hajm yoki moslashuvchanlik — qaysi biri muhim boʻlmasin, yukingiz uchun toʻgʻri logistika yechimini quramiz va u manzilga yetguncha kuzatib boramiz.',
                ],
            ],
            'advantages' => [
                'heading' => [
                    'en' => 'One partner. Every step of the journey.',
                    'ru' => 'Один партнёр. На каждом этапе пути.',
                    'uz' => 'Bitta hamkor. Yoʻlning har bir bosqichida.',
                ],
            ],
            'news' => [
                'heading' => [
                    'en' => 'News from a moving world.',
                    'ru' => 'Новости из мира в движении.',
                    'uz' => 'Harakatdagi dunyo yangiliklari.',
                ],
            ],
            'quote' => [
                'heading' => [
                    'en' => 'Let’s get your cargo moving',
                    'ru' => 'Давайте отправим ваш груз',
                    'uz' => 'Keling, yukingizni yoʻlga chiqaramiz',
                ],
                'text' => [
                    'en' => 'Tell us where your cargo is going and when it needs to move. We’ll help you find the right shipping option and estimate the cost.',
                    'ru' => 'Расскажите, куда и когда нужно доставить груз. Мы подберём оптимальный способ перевозки и рассчитаем стоимость.',
                    'uz' => 'Yukingiz qayerga va qachon yetkazilishi kerakligini ayting. Biz toʻgʻri tashish usulini tanlab, narxini hisoblab beramiz.',
                ],
                'image' => $this->storeImage('quote-truck.jpg', 'site'),
            ],
            'footer' => [
                'heading' => [
                    'en' => 'Ready to Move Your Business Forward?',
                    'ru' => 'Готовы двигать бизнес вперёд?',
                    'uz' => 'Biznesingizni oldinga siljitishga tayyormisiz?',
                ],
                'text' => [
                    'en' => 'Get a reliable logistics solution tailored to your shipment. Tell us where it needs to go — we’ll handle the rest.',
                    'ru' => 'Получите надёжное логистическое решение для вашего груза. Скажите, куда его доставить, — об остальном позаботимся мы.',
                    'uz' => 'Yukingiz uchun ishonchli logistika yechimini oling. Uni qayerga yetkazish kerakligini ayting — qolganini oʻzimiz hal qilamiz.',
                ],
            ],
            'company' => [
                'tagline' => [
                    'en' => 'International logistics & freight forwarding',
                    'ru' => 'Международная логистика и экспедирование грузов',
                    'uz' => 'Xalqaro logistika va yuk ekspeditorligi',
                ],
                'address' => [
                    'en' => 'Head office — Uzbekistan, Tashkent, Alisher Navoi 21-house',
                    'ru' => 'Головной офис — Узбекистан, Ташкент, ул. Алишера Навои, 21',
                    'uz' => 'Bosh ofis — Oʻzbekiston, Toshkent, Alisher Navoiy koʻchasi, 21-uy',
                ],
                'office_address' => [
                    'en' => 'Tashkent, Amir Temur Ave. 107B, office 12',
                    'ru' => 'Ташкент, пр. Амира Темура, 107Б, офис 12',
                    'uz' => 'Toshkent, Amir Temur shoh koʻchasi, 107B, 12-ofis',
                ],
                'working_hours' => [
                    'en' => 'Mon–Sat, 09:00–18:00',
                    'ru' => 'Пн–Сб, 09:00–18:00',
                    'uz' => 'Du–Sh, 09:00–18:00',
                ],
                'telegram_note' => [
                    'en' => 'Usually replies within 15 minutes during working hours',
                    'ru' => 'Обычно отвечаем в течение 15 минут в рабочее время',
                    'uz' => 'Ish vaqtida odatda 15 daqiqa ichida javob beramiz',
                ],
            ],
            'contacts' => [
                'email' => 'hello@egsgroup.com',
                'phone' => '+45 121 231 289',
                'office_phone' => '+998 71 200 00 00',
                'office_email' => 'info@egsgroup.uz',
                'sales_email' => 'sales@egsgroup.example',
                'careers_email' => 'hr@egsgroup.example',
                'account_url' => null,
                'vacancies_url' => 'https://candidate.websol.uz/',
                'linkedin' => 'https://www.linkedin.com/',
                'twitter' => 'https://x.com/',
                'facebook' => 'https://www.facebook.com/',
                'instagram' => 'https://www.instagram.com/',
                'telegram' => 'https://t.me/',
                'telegram_channel' => 'https://t.me/',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function statistics(): array
    {
        $statistics = [
            [['en' => 'Years moving cargo', 'ru' => 'Лет перевозим грузы', 'uz' => 'Yil yuk tashishda'], '12+', StatisticIcon::Cargo, ['en' => 'On the market since 2014', 'ru' => 'На рынке с 2014 года', 'uz' => '2014 yildan beri bozorda'], true],
            [['en' => 'Clients Served', 'ru' => 'Довольных клиентов', 'uz' => 'Mijozlarga xizmat'], '640+', StatisticIcon::Clients, ['en' => 'From SMEs to industrial groups', 'ru' => 'От малого бизнеса до промышленных групп', 'uz' => 'Kichik biznesdan sanoat guruhlarigacha'], true],
            [['en' => 'Global Offices', 'ru' => 'Офисов по миру', 'uz' => 'Dunyo boʻylab ofislar'], '9+', StatisticIcon::Globe, ['en' => 'Asia, Europe and the Middle East', 'ru' => 'Азия, Европа и Ближний Восток', 'uz' => 'Osiyo, Yevropa va Yaqin Sharq'], true],
            [['en' => 'Shipments delivered', 'ru' => 'Доставленных грузов', 'uz' => 'Yetkazilgan yuklar'], '10K+', null, ['en' => 'By road, air, sea and rail', 'ru' => 'Авто, авиа, море и ж/д', 'uz' => 'Avtomobil, havo, dengiz va temir yoʻl orqali'], false],
        ];

        return array_values(collect($statistics)->map(fn (array $statistic, int $index): array => [
            'label' => $statistic[0],
            'value' => $statistic[1],
            'icon' => $statistic[2],
            'caption' => $statistic[3],
            'show_on_home' => $statistic[4],
            'show_on_about' => true,
            'sort_order' => $index,
        ])->all());
    }

    /**
     * The services: a slide on the home page and a page in the solutions catalog each.
     *
     * @return list<array<string, mixed>>
     */
    protected function solutions(): array
    {
        $advantage = fn (FeatureIcon $icon, array $title, array $text): array => ['icon' => $icon->value, 'title' => $title, 'text' => $text];
        $fact = fn (array $label, array $value): array => ['label' => $label, 'value' => $value];
        $transitLabel = ['en' => 'Transit time', 'ru' => 'Срок доставки', 'uz' => 'Yetkazish muddati'];
        $formatsLabel = ['en' => 'Formats', 'ru' => 'Форматы', 'uz' => 'Formatlar'];
        $trackingLabel = ['en' => 'Tracking', 'ru' => 'Отслеживание', 'uz' => 'Kuzatish'];

        return [
            [
                'slug' => 'road-freight',
                'icon' => FeatureIcon::Truck,
                'title' => ['en' => 'Road Freight', 'ru' => 'Автоперевозки', 'uz' => 'Avtomobil tashuvi'],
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
                'transit_time' => ['en' => '5–14 days', 'ru' => '5–14 дней', 'uz' => '5–14 kun'],
                'best_for' => ['en' => 'Regular B2B supplies', 'ru' => 'Регулярные B2B-поставки', 'uz' => 'Muntazam B2B yetkazmalar'],
                'overview_heading' => [
                    'en' => 'Road freight is the backbone of trade in Central Asia — and the service we know best.',
                    'ru' => 'Автоперевозки — основа торговли в Центральной Азии и услуга, которую мы знаем лучше всего.',
                    'uz' => 'Avtomobil tashuvi — Markaziy Osiyo savdosining asosi va biz eng yaxshi biladigan xizmat.',
                ],
                'overview_body' => [
                    'en' => "We move full truckloads (FTL) and consolidated cargo (LTL) between China, Turkey, Europe, Russia and every country of Central Asia. Each shipment gets a dedicated manager who plans the route, books the right vehicle — tilt, refrigerated or oversized — and prepares the CMR, TIR and customs documents.\n\nWhile your cargo is on the road you see its GPS position and status in the client portal, and we notify you at every border crossing. Typical transit time is 5–14 days depending on the route.",
                    'ru' => "Мы перевозим полные (FTL) и сборные (LTL) грузы между Китаем, Турцией, Европой, Россией и всеми странами Центральной Азии. За каждой перевозкой закреплён менеджер: он строит маршрут, подбирает транспорт — тент, рефрижератор или негабарит — и готовит CMR, TIR и таможенные документы.\n\nПока груз в пути, вы видите его GPS-позицию и статус в личном кабинете, а мы сообщаем о каждом пересечении границы. Обычный срок доставки — 5–14 дней в зависимости от маршрута.",
                    'uz' => "Biz Xitoy, Turkiya, Yevropa, Rossiya va Markaziy Osiyoning barcha davlatlari oʻrtasida toʻliq (FTL) va yigʻma (LTL) yuklarni tashiymiz. Har bir yukka menejer biriktiriladi: u yoʻnalishni tuzadi, mos transportni — tent, refrijerator yoki katta gabaritli — tanlaydi va CMR, TIR hamda bojxona hujjatlarini tayyorlaydi.\n\nYuk yoʻldaligida uning GPS joylashuvi va holatini shaxsiy kabinetda koʻrasiz, biz esa har bir chegaradan oʻtishda xabar beramiz. Odatiy yetkazish muddati yoʻnalishga qarab 5–14 kun.",
                ],
                'facts' => [
                    $fact($transitLabel, ['en' => '5–14 days', 'ru' => '5–14 дней', 'uz' => '5–14 kun']),
                    $fact(['en' => 'Coverage', 'ru' => 'География', 'uz' => 'Qamrov'], ['en' => '30+ countries', 'ru' => '30+ стран', 'uz' => '30+ davlat']),
                    $fact($formatsLabel, ['en' => 'FTL · LTL · Oversized', 'ru' => 'FTL · LTL · Негабарит', 'uz' => 'FTL · LTL · Katta gabarit']),
                    $fact($trackingLabel, ['en' => 'GPS, 24/7', 'ru' => 'GPS, 24/7', 'uz' => 'GPS, 24/7']),
                ],
                'advantages_heading' => ['en' => "Why ship by road\nwith EGS.", 'ru' => "Почему автоперевозки\nс EGS.", 'uz' => "Nega avtomobil tashuvi\nEGS bilan."],
                'advantages_intro' => [
                    'en' => 'Six reasons companies across the region trust us with their road freight.',
                    'ru' => 'Шесть причин, по которым компании региона доверяют нам свои автоперевозки.',
                    'uz' => 'Mintaqa kompaniyalari avtomobil tashuvlarini bizga ishonib topshirishining olti sababi.',
                ],
                'advantages' => [
                    $advantage(FeatureIcon::Bolt, ['en' => 'Fast delivery', 'ru' => 'Быстрая доставка', 'uz' => 'Tez yetkazish'], [
                        'en' => 'Express lines and team drivers on priority routes cut transit time by up to 30%.',
                        'ru' => 'Экспресс-линии и сменные экипажи на приоритетных маршрутах сокращают срок доставки до 30%.',
                        'uz' => 'Ustuvor yoʻnalishlarda ekspress liniyalar va almashinuvchi haydovchilar yetkazish muddatini 30% gacha qisqartiradi.',
                    ]),
                    $advantage(FeatureIcon::Route, ['en' => 'Reliable routes', 'ru' => 'Надёжные маршруты', 'uz' => 'Ishonchli yoʻnalishlar'], [
                        'en' => 'Proven corridors and backup routes for every border crossing.',
                        'ru' => 'Проверенные коридоры и запасные маршруты для каждого погранперехода.',
                        'uz' => 'Har bir chegara oʻtish punkti uchun sinalgan yoʻlaklar va zaxira yoʻnalishlar.',
                    ]),
                    $advantage(FeatureIcon::MapPin, ['en' => 'Cargo status tracking', 'ru' => 'Отслеживание статуса', 'uz' => 'Yuk holatini kuzatish'], [
                        'en' => 'GPS position and milestone updates in the client portal, 24/7.',
                        'ru' => 'GPS-позиция и этапы перевозки в личном кабинете 24/7.',
                        'uz' => 'Shaxsiy kabinetda GPS joylashuvi va tashuv bosqichlari 24/7.',
                    ]),
                    $advantage(FeatureIcon::Document, ['en' => 'Help with documents', 'ru' => 'Помощь с документами', 'uz' => 'Hujjatlar boʻyicha yordam'], [
                        'en' => 'CMR, TIR, EX-1 and certificates of origin prepared by our brokers.',
                        'ru' => 'CMR, TIR, EX-1 и сертификаты происхождения готовят наши брокеры.',
                        'uz' => 'CMR, TIR, EX-1 va kelib chiqish sertifikatlarini brokerlarimiz tayyorlaydi.',
                    ]),
                    $advantage(FeatureIcon::Sliders, ['en' => 'Tailored logistics', 'ru' => 'Индивидуальная логистика', 'uz' => 'Moslashtirilgan logistika'], [
                        'en' => 'Temperature control, oversized cargo and multi-stop deliveries.',
                        'ru' => 'Температурный режим, негабаритные грузы и доставка с несколькими точками.',
                        'uz' => 'Harorat rejimi, katta gabaritli yuklar va bir necha manzilga yetkazish.',
                    ]),
                    $advantage(FeatureIcon::Tag, ['en' => 'Transparent pricing', 'ru' => 'Прозрачные цены', 'uz' => 'Shaffof narxlar'], [
                        'en' => 'One fixed quote with no hidden fees — fuel, tolls and border costs included.',
                        'ru' => 'Одна фиксированная цена без скрытых платежей — топливо, дороги и границы включены.',
                        'uz' => 'Yashirin toʻlovlarsiz bitta qatʼiy narx — yoqilgʻi, yoʻl va chegara xarajatlari kiritilgan.',
                    ]),
                ],
                'quote_heading' => ['en' => 'Get a road freight quote within 2 hours.', 'ru' => 'Расчёт автоперевозки за 2 часа.', 'uz' => 'Avtomobil tashuvi narxini 2 soatda oling.'],
                'image' => $this->storeImage('solution-road.jpg', 'solutions'),
                'show_on_home' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'air-freight',
                'icon' => FeatureIcon::Plane,
                'title' => ['en' => 'Air Freight', 'ru' => 'Авиаперевозки', 'uz' => 'Havo tashuvi'],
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
                'transit_time' => ['en' => '1–5 days', 'ru' => '1–5 дней', 'uz' => '1–5 kun'],
                'best_for' => ['en' => 'Urgent & high-value cargo', 'ru' => 'Срочные и ценные грузы', 'uz' => 'Shoshilinch va qimmatbaho yuklar'],
                'overview_heading' => [
                    'en' => 'When time matters most, air freight gets your cargo there in days, not weeks.',
                    'ru' => 'Когда важно время, авиаперевозка доставит груз за дни, а не недели.',
                    'uz' => 'Vaqt muhim boʻlganda havo tashuvi yukingizni haftalarda emas, kunlarda yetkazadi.',
                ],
                'overview_body' => [
                    'en' => "We book space with partner airlines through Tashkent, Dubai, Istanbul and the main hubs of China and Europe. Your manager picks the best routing, prepares the air waybill and arranges pickup, export clearance and delivery at destination.\n\nYou see every flight and status update in the client portal, and we also handle dangerous goods, temperature-sensitive cargo and oversized pieces. Typical transit time is 1–5 days.",
                    'ru' => "Мы бронируем места у партнёрских авиакомпаний через Ташкент, Дубай, Стамбул и крупнейшие хабы Китая и Европы. Менеджер подбирает лучший маршрут, оформляет авианакладную и организует забор груза, экспортное оформление и доставку в пункте назначения.\n\nВсе рейсы и статусы видны в личном кабинете. Мы также перевозим опасные, температурные и негабаритные грузы. Обычный срок доставки — 1–5 дней.",
                    'uz' => "Hamkor aviakompaniyalarda Toshkent, Dubay, Istanbul hamda Xitoy va Yevropaning yirik xablari orqali joy band qilamiz. Menejer eng yaxshi yoʻnalishni tanlaydi, aviayuk xatini rasmiylashtiradi va yukni olish, eksport rasmiylashtiruvi hamda manzilda yetkazishni tashkil qiladi.\n\nBarcha reyslar va holatlar shaxsiy kabinetda koʻrinadi. Xavfli, haroratga sezgir va katta gabaritli yuklarni ham tashiymiz. Odatiy yetkazish muddati 1–5 kun.",
                ],
                'facts' => [
                    $fact($transitLabel, ['en' => '1–5 days', 'ru' => '1–5 дней', 'uz' => '1–5 kun']),
                    $fact(['en' => 'Coverage', 'ru' => 'География', 'uz' => 'Qamrov'], ['en' => '100+ airports', 'ru' => '100+ аэропортов', 'uz' => '100+ aeroport']),
                    $fact($formatsLabel, ['en' => 'General · Express · Charter', 'ru' => 'Генеральный · Экспресс · Чартер', 'uz' => 'Umumiy · Ekspress · Charter']),
                    $fact($trackingLabel, ['en' => 'Flight status, 24/7', 'ru' => 'Статус рейса, 24/7', 'uz' => 'Reys holati, 24/7']),
                ],
                'advantages_heading' => ['en' => "Why ship by air\nwith EGS.", 'ru' => "Почему авиаперевозки\nс EGS.", 'uz' => "Nega havo tashuvi\nEGS bilan."],
                'advantages_intro' => [
                    'en' => 'Six reasons companies choose us for their urgent and valuable cargo.',
                    'ru' => 'Шесть причин, по которым нам доверяют срочные и ценные грузы.',
                    'uz' => 'Shoshilinch va qimmatbaho yuklar uchun bizni tanlashlarining olti sababi.',
                ],
                'advantages' => [
                    $advantage(FeatureIcon::Bolt, ['en' => 'Fast delivery', 'ru' => 'Быстрая доставка', 'uz' => 'Tez yetkazish'], [
                        'en' => 'Direct and connecting flights from the main hubs of Asia, Europe and the Middle East.',
                        'ru' => 'Прямые и стыковочные рейсы из главных хабов Азии, Европы и Ближнего Востока.',
                        'uz' => 'Osiyo, Yevropa va Yaqin Sharqning asosiy xablaridan toʻgʻridan-toʻgʻri va ulanuvchi reyslar.',
                    ]),
                    $advantage(FeatureIcon::ShieldCheck, ['en' => 'Guaranteed space', 'ru' => 'Гарантированные места', 'uz' => 'Kafolatlangan joy'], [
                        'en' => 'Allocations with partner airlines keep space available in peak season.',
                        'ru' => 'Квоты у партнёрских авиакомпаний сохраняют места даже в высокий сезон.',
                        'uz' => 'Hamkor aviakompaniyalardagi kvotalar mavsum avjida ham joyni saqlaydi.',
                    ]),
                    $advantage(FeatureIcon::MapPin, ['en' => 'Shipment tracking', 'ru' => 'Отслеживание груза', 'uz' => 'Yukni kuzatish'], [
                        'en' => 'Flight details and status updates in the client portal, 24/7.',
                        'ru' => 'Данные рейса и статусы в личном кабинете 24/7.',
                        'uz' => 'Shaxsiy kabinetda reys maʼlumotlari va holatlar 24/7.',
                    ]),
                    $advantage(FeatureIcon::Document, ['en' => 'Help with documents', 'ru' => 'Помощь с документами', 'uz' => 'Hujjatlar boʻyicha yordam'], [
                        'en' => 'Air waybills, export declarations and certificates prepared by our team.',
                        'ru' => 'Авианакладные, экспортные декларации и сертификаты готовит наша команда.',
                        'uz' => 'Aviayuk xatlari, eksport deklaratsiyalari va sertifikatlarni jamoamiz tayyorlaydi.',
                    ]),
                    $advantage(FeatureIcon::Sliders, ['en' => 'Special cargo', 'ru' => 'Особые грузы', 'uz' => 'Maxsus yuklar'], [
                        'en' => 'Dangerous goods, perishables and temperature-controlled shipments.',
                        'ru' => 'Опасные, скоропортящиеся и температурные грузы.',
                        'uz' => 'Xavfli, tez buziladigan va harorat nazoratidagi yuklar.',
                    ]),
                    $advantage(FeatureIcon::Tag, ['en' => 'Transparent pricing', 'ru' => 'Прозрачные цены', 'uz' => 'Shaffof narxlar'], [
                        'en' => 'One quote that includes airport fees, fuel and security surcharges.',
                        'ru' => 'Одна цена, в которую входят аэропортовые сборы, топливные и охранные надбавки.',
                        'uz' => 'Aeroport yigʻimlari, yoqilgʻi va xavfsizlik ustamalari kiritilgan bitta narx.',
                    ]),
                ],
                'quote_heading' => ['en' => 'Get an air freight quote within 2 hours.', 'ru' => 'Расчёт авиаперевозки за 2 часа.', 'uz' => 'Havo tashuvi narxini 2 soatda oling.'],
                'image' => $this->storeImage('news-shipping.jpg', 'solutions'),
                'show_on_home' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'ocean-freight',
                'icon' => FeatureIcon::Ship,
                'title' => ['en' => 'Ocean Freight', 'ru' => 'Морские перевозки', 'uz' => 'Dengiz tashuvi'],
                'description' => [
                    'en' => 'Cost-effective FCL and LCL sea freight through major ports, with door-to-door options.',
                    'ru' => 'Выгодные морские перевозки FCL и LCL через крупные порты, включая доставку «от двери до двери».',
                    'uz' => 'Yirik portlar orqali tejamkor FCL va LCL dengiz tashuvi, «eshikdan eshikkacha» variantlari bilan.',
                ],
                'summary' => [
                    'en' => 'FCL and LCL shipping via ports in China, the UAE and Turkey, with inland delivery to your warehouse.',
                    'ru' => 'FCL- и LCL-перевозки через порты Китая, ОАЭ и Турции с доставкой до вашего склада.',
                    'uz' => 'Xitoy, BAA va Turkiya portlari orqali FCL va LCL tashuvlari, omboringizgacha yetkazish bilan.',
                ],
                'intro' => [
                    'en' => 'FCL and LCL sea freight through the ports of China, the UAE and Turkey — with inland delivery to your warehouse.',
                    'ru' => 'Морские перевозки FCL и LCL через порты Китая, ОАЭ и Турции — с доставкой до вашего склада.',
                    'uz' => 'Xitoy, BAA va Turkiya portlari orqali FCL va LCL dengiz tashuvi — omboringizgacha yetkazish bilan.',
                ],
                'transit_time' => ['en' => '25–45 days', 'ru' => '25–45 дней', 'uz' => '25–45 kun'],
                'best_for' => ['en' => 'Large volumes at low cost', 'ru' => 'Большие объёмы недорого', 'uz' => 'Katta hajmlar arzon narxda'],
                'overview_heading' => [
                    'en' => 'Sea freight is the most cost-effective way to move large volumes over long distances.',
                    'ru' => 'Морская перевозка — самый выгодный способ доставить большие объёмы на дальние расстояния.',
                    'uz' => 'Dengiz tashuvi — katta hajmlarni uzoq masofaga yetkazishning eng tejamkor usuli.',
                ],
                'overview_body' => [
                    'en' => "We ship full containers (FCL) and consolidated cargo (LCL) through Shanghai, Ningbo, Jebel Ali, Mersin and other major ports, then bring it inland by rail or truck. One manager books the vessel, prepares the bill of lading and coordinates the port and customs formalities.\n\nYou follow the vessel and every port milestone in the client portal. Typical transit time is 25–45 days door to door, depending on the route.",
                    'ru' => "Мы отправляем полные контейнеры (FCL) и сборные грузы (LCL) через Шанхай, Нинбо, Джебель-Али, Мерсин и другие крупные порты, а затем доставляем их вглубь материка по железной дороге или автотранспортом. Один менеджер бронирует судно, оформляет коносамент и координирует портовые и таможенные формальности.\n\nДвижение судна и каждый этап в порту видны в личном кабинете. Обычный срок доставки от двери до двери — 25–45 дней в зависимости от маршрута.",
                    'uz' => "Toʻliq konteynerlar (FCL) va yigʻma yuklarni (LCL) Shanxay, Ninbo, Jebel Ali, Mersin va boshqa yirik portlar orqali joʻnatamiz, keyin ularni temir yoʻl yoki avtomobil orqali ichkariga olib kelamiz. Bitta menejer kemani band qiladi, konosamentni rasmiylashtiradi va port hamda bojxona rasmiyatchiliklarini muvofiqlashtiradi.\n\nKema harakati va portdagi har bir bosqich shaxsiy kabinetda koʻrinadi. Eshikdan eshikkacha odatiy muddat yoʻnalishga qarab 25–45 kun.",
                ],
                'facts' => [
                    $fact($transitLabel, ['en' => '25–45 days', 'ru' => '25–45 дней', 'uz' => '25–45 kun']),
                    $fact(['en' => 'Ports', 'ru' => 'Порты', 'uz' => 'Portlar'], ['en' => '50+ worldwide', 'ru' => '50+ по миру', 'uz' => 'Dunyo boʻylab 50+']),
                    $fact($formatsLabel, ['en' => 'FCL · LCL · Reefer', 'ru' => 'FCL · LCL · Рефконтейнер', 'uz' => 'FCL · LCL · Refkonteyner']),
                    $fact($trackingLabel, ['en' => 'Vessel & port status', 'ru' => 'Статус судна и порта', 'uz' => 'Kema va port holati']),
                ],
                'advantages_heading' => ['en' => "Why ship by sea\nwith EGS.", 'ru' => "Почему морские перевозки\nс EGS.", 'uz' => "Nega dengiz tashuvi\nEGS bilan."],
                'advantages_intro' => [
                    'en' => 'Six reasons companies trust us with their containers.',
                    'ru' => 'Шесть причин, по которым нам доверяют контейнерные перевозки.',
                    'uz' => 'Konteyner tashuvlarini bizga ishonib topshirishlarining olti sababi.',
                ],
                'advantages' => [
                    $advantage(FeatureIcon::Tag, ['en' => 'Low cost per ton', 'ru' => 'Низкая цена за тонну', 'uz' => 'Tonnasiga arzon narx'], [
                        'en' => 'The best price for heavy and bulky cargo on long routes.',
                        'ru' => 'Лучшая цена для тяжёлых и объёмных грузов на дальних маршрутах.',
                        'uz' => 'Uzoq yoʻnalishlarda ogʻir va hajmli yuklar uchun eng yaxshi narx.',
                    ]),
                    $advantage(FeatureIcon::Route, ['en' => 'Door-to-door delivery', 'ru' => 'От двери до двери', 'uz' => 'Eshikdan eshikkacha'], [
                        'en' => 'Port handling, inland transport and delivery to your warehouse in one quote.',
                        'ru' => 'Портовая обработка, доставка вглубь материка и до склада — в одной цене.',
                        'uz' => 'Portdagi ishlov, ichki tashuv va omborgacha yetkazish — bitta narxda.',
                    ]),
                    $advantage(FeatureIcon::MapPin, ['en' => 'Vessel tracking', 'ru' => 'Отслеживание судна', 'uz' => 'Kemani kuzatish'], [
                        'en' => 'Vessel position and port milestones in the client portal.',
                        'ru' => 'Позиция судна и этапы в порту в личном кабинете.',
                        'uz' => 'Shaxsiy kabinetda kema joylashuvi va portdagi bosqichlar.',
                    ]),
                    $advantage(FeatureIcon::Document, ['en' => 'Help with documents', 'ru' => 'Помощь с документами', 'uz' => 'Hujjatlar boʻyicha yordam'], [
                        'en' => 'Bills of lading, certificates and customs declarations prepared for you.',
                        'ru' => 'Коносаменты, сертификаты и таможенные декларации мы готовим за вас.',
                        'uz' => 'Konosamentlar, sertifikatlar va bojxona deklaratsiyalarini siz uchun tayyorlaymiz.',
                    ]),
                    $advantage(FeatureIcon::Sliders, ['en' => 'Flexible formats', 'ru' => 'Гибкие форматы', 'uz' => 'Moslashuvchan formatlar'], [
                        'en' => 'Full containers, consolidated cargo and refrigerated containers.',
                        'ru' => 'Полные контейнеры, сборные грузы и рефконтейнеры.',
                        'uz' => 'Toʻliq konteynerlar, yigʻma yuklar va refkonteynerlar.',
                    ]),
                    $advantage(FeatureIcon::ShieldCheck, ['en' => 'Reliable partners', 'ru' => 'Надёжные партнёры', 'uz' => 'Ishonchli hamkorlar'], [
                        'en' => 'Contracts with leading lines and agents at every major port.',
                        'ru' => 'Договоры с ведущими линиями и агентами в каждом крупном порту.',
                        'uz' => 'Yetakchi liniyalar va har bir yirik portdagi agentlar bilan shartnomalar.',
                    ]),
                ],
                'quote_heading' => ['en' => 'Get a sea freight quote within 2 hours.', 'ru' => 'Расчёт морской перевозки за 2 часа.', 'uz' => 'Dengiz tashuvi narxini 2 soatda oling.'],
                'image' => $this->storeImage('advantage-experience.jpg', 'solutions'),
                'show_on_home' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'rail-freight',
                'icon' => FeatureIcon::Train,
                'title' => ['en' => 'Rail Freight', 'ru' => 'Железнодорожные перевозки', 'uz' => 'Temir yoʻl tashuvi'],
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
                'transit_time' => ['en' => '12–20 days', 'ru' => '12–20 дней', 'uz' => '12–20 kun'],
                'best_for' => ['en' => 'Containers on long routes', 'ru' => 'Контейнеры на дальние расстояния', 'uz' => 'Uzoq yoʻnalishdagi konteynerlar'],
                'overview_heading' => [
                    'en' => 'Rail links China, Central Asia and Europe — a balance of speed and cost for heavy cargo.',
                    'ru' => 'Железная дорога связывает Китай, Центральную Азию и Европу — баланс скорости и цены для тяжёлых грузов.',
                    'uz' => 'Temir yoʻl Xitoy, Markaziy Osiyo va Yevropani bogʻlaydi — ogʻir yuklar uchun tezlik va narx muvozanati.',
                ],
                'overview_body' => [
                    'en' => "We move containers and wagons through Khorgos, Altynkol and the Middle Corridor, handling the change of gauge, transshipment and transit permits along the way. Your manager plans the route, books the platforms and prepares the railway bill and customs documents.\n\nYou see the station and status of every container in the client portal. Typical transit time is 12–20 days depending on the route.",
                    'ru' => "Мы перевозим контейнеры и вагоны через Хоргос, Алтынколь и Средний коридор, берём на себя смену колеи, перевалку и транзитные разрешения. Менеджер строит маршрут, бронирует платформы и готовит железнодорожную накладную и таможенные документы.\n\nСтанция и статус каждого контейнера видны в личном кабинете. Обычный срок доставки — 12–20 дней в зависимости от маршрута.",
                    'uz' => "Konteyner va vagonlarni Xorgos, Oltinkoʻl va Oʻrta yoʻlak orqali tashiymiz, izni almashtirish, qayta yuklash va tranzit ruxsatnomalarini oʻz zimmamizga olamiz. Menejer yoʻnalishni tuzadi, platformalarni band qiladi va temir yoʻl yuk xati hamda bojxona hujjatlarini tayyorlaydi.\n\nHar bir konteynerning stansiyasi va holati shaxsiy kabinetda koʻrinadi. Odatiy yetkazish muddati yoʻnalishga qarab 12–20 kun.",
                ],
                'facts' => [
                    $fact($transitLabel, ['en' => '12–20 days', 'ru' => '12–20 дней', 'uz' => '12–20 kun']),
                    $fact(['en' => 'Corridors', 'ru' => 'Коридоры', 'uz' => 'Yoʻlaklar'], ['en' => 'China · CIS · Europe', 'ru' => 'Китай · СНГ · Европа', 'uz' => 'Xitoy · MDH · Yevropa']),
                    $fact($formatsLabel, ['en' => 'Containers · Wagons', 'ru' => 'Контейнеры · Вагоны', 'uz' => 'Konteynerlar · Vagonlar']),
                    $fact($trackingLabel, ['en' => 'Station updates', 'ru' => 'По станциям', 'uz' => 'Stansiyalar boʻyicha']),
                ],
                'advantages_heading' => ['en' => "Why ship by rail\nwith EGS.", 'ru' => "Почему ж/д перевозки\nс EGS.", 'uz' => "Nega temir yoʻl tashuvi\nEGS bilan."],
                'advantages_intro' => [
                    'en' => 'Six reasons companies move their containers by rail with us.',
                    'ru' => 'Шесть причин, по которым компании везут с нами контейнеры по железной дороге.',
                    'uz' => 'Kompaniyalar konteynerlarini biz bilan temir yoʻl orqali tashishining olti sababi.',
                ],
                'advantages' => [
                    $advantage(FeatureIcon::Clock, ['en' => 'Predictable schedules', 'ru' => 'Предсказуемое расписание', 'uz' => 'Aniq jadval'], [
                        'en' => 'Regular block trains run on fixed weekly departures.',
                        'ru' => 'Регулярные контейнерные поезда отправляются по фиксированному графику каждую неделю.',
                        'uz' => 'Muntazam konteyner poyezdlari har hafta qatʼiy jadval boʻyicha joʻnaydi.',
                    ]),
                    $advantage(FeatureIcon::Tag, ['en' => 'Balanced cost', 'ru' => 'Оптимальная цена', 'uz' => 'Maqbul narx'], [
                        'en' => 'Up to twice as fast as sea and far cheaper than air.',
                        'ru' => 'До двух раз быстрее моря и намного дешевле авиа.',
                        'uz' => 'Dengizdan ikki baravargacha tez va havodan ancha arzon.',
                    ]),
                    $advantage(FeatureIcon::MapPin, ['en' => 'Container tracking', 'ru' => 'Отслеживание контейнеров', 'uz' => 'Konteynerlarni kuzatish'], [
                        'en' => 'Station-by-station status updates in the client portal.',
                        'ru' => 'Статус по каждой станции в личном кабинете.',
                        'uz' => 'Shaxsiy kabinetda har bir stansiya boʻyicha holat.',
                    ]),
                    $advantage(FeatureIcon::Document, ['en' => 'Help with documents', 'ru' => 'Помощь с документами', 'uz' => 'Hujjatlar boʻyicha yordam'], [
                        'en' => 'Railway bills, transit permits and customs declarations handled for you.',
                        'ru' => 'Ж/д накладные, транзитные разрешения и таможенные декларации — на нас.',
                        'uz' => 'Temir yoʻl yuk xatlari, tranzit ruxsatnomalari va bojxona deklaratsiyalari — bizning zimmamizda.',
                    ]),
                    $advantage(FeatureIcon::Package, ['en' => 'Heavy and bulky cargo', 'ru' => 'Тяжёлые и объёмные грузы', 'uz' => 'Ogʻir va hajmli yuklar'], [
                        'en' => 'Wagons and platforms for machinery, metal and building materials.',
                        'ru' => 'Вагоны и платформы для техники, металла и стройматериалов.',
                        'uz' => 'Texnika, metall va qurilish materiallari uchun vagon va platformalar.',
                    ]),
                    $advantage(FeatureIcon::Globe, ['en' => 'Lower emissions', 'ru' => 'Меньше выбросов', 'uz' => 'Kamroq chiqindi'], [
                        'en' => 'Rail produces far less CO2 per ton than road or air transport.',
                        'ru' => 'Железная дорога даёт намного меньше CO2 на тонну, чем авто- и авиатранспорт.',
                        'uz' => 'Temir yoʻl har bir tonnaga avtomobil va havo transportiga qaraganda ancha kam CO2 chiqaradi.',
                    ]),
                ],
                'quote_heading' => ['en' => 'Get a rail freight quote within 2 hours.', 'ru' => 'Расчёт ж/д перевозки за 2 часа.', 'uz' => 'Temir yoʻl tashuvi narxini 2 soatda oling.'],
                'image' => $this->storeImage('news-central-asia.jpg', 'solutions'),
                'show_on_home' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'courier-delivery',
                'icon' => FeatureIcon::Package,
                'title' => ['en' => 'Courier Delivery', 'ru' => 'Курьерская доставка', 'uz' => 'Kuryerlik yetkazish'],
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
                'transit_time' => ['en' => '1–3 days', 'ru' => '1–3 дня', 'uz' => '1–3 kun'],
                'best_for' => ['en' => 'Documents & small parcels', 'ru' => 'Документы и небольшие посылки', 'uz' => 'Hujjatlar va kichik posilkalar'],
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
                    $fact($transitLabel, ['en' => '1–3 days', 'ru' => '1–3 дня', 'uz' => '1–3 kun']),
                    $fact(['en' => 'Coverage', 'ru' => 'География', 'uz' => 'Qamrov'], ['en' => '200+ countries', 'ru' => '200+ стран', 'uz' => '200+ davlat']),
                    $fact($formatsLabel, ['en' => 'Documents · Parcels', 'ru' => 'Документы · Посылки', 'uz' => 'Hujjatlar · Posilkalar']),
                    $fact($trackingLabel, ['en' => 'Tracking number', 'ru' => 'Трек-номер', 'uz' => 'Trek-raqam']),
                ],
                'advantages_heading' => ['en' => "Why send parcels\nwith EGS.", 'ru' => "Почему отправлять\nпосылки с EGS.", 'uz' => "Nega posilkalarni\nEGS bilan yuborish kerak."],
                'advantages_intro' => [
                    'en' => 'Six reasons companies trust us with their documents and parcels.',
                    'ru' => 'Шесть причин, по которым нам доверяют документы и посылки.',
                    'uz' => 'Hujjat va posilkalarni bizga ishonib topshirishlarining olti sababi.',
                ],
                'advantages' => [
                    $advantage(FeatureIcon::Bolt, ['en' => 'Same-day pickup', 'ru' => 'Забор в день обращения', 'uz' => 'Murojaat kuni olib ketish'], [
                        'en' => 'We collect from your office on the day you call.',
                        'ru' => 'Заберём отправление из офиса в день звонка.',
                        'uz' => 'Qoʻngʻiroq qilgan kuningiz joʻnatmani ofisdan olib ketamiz.',
                    ]),
                    $advantage(FeatureIcon::Route, ['en' => 'Door to door', 'ru' => 'От двери до двери', 'uz' => 'Eshikdan eshikkacha'], [
                        'en' => 'From your desk to the recipient’s hands, locally and abroad.',
                        'ru' => 'От вашего стола до рук получателя — по стране и за рубежом.',
                        'uz' => 'Stolingizdan qabul qiluvchining qoʻliga qadar — mamlakat ichida va xorijda.',
                    ]),
                    $advantage(FeatureIcon::MapPin, ['en' => 'Parcel tracking', 'ru' => 'Отслеживание посылок', 'uz' => 'Posilkani kuzatish'], [
                        'en' => 'A tracking number and status updates for every parcel.',
                        'ru' => 'Трек-номер и статусы для каждой посылки.',
                        'uz' => 'Har bir posilka uchun trek-raqam va holatlar.',
                    ]),
                    $advantage(FeatureIcon::Document, ['en' => 'Customs paperwork', 'ru' => 'Таможенные документы', 'uz' => 'Bojxona hujjatlari'], [
                        'en' => 'Invoices and declarations for international parcels prepared for you.',
                        'ru' => 'Инвойсы и декларации для международных посылок подготовим за вас.',
                        'uz' => 'Xalqaro posilkalar uchun invoys va deklaratsiyalarni siz uchun tayyorlaymiz.',
                    ]),
                    $advantage(FeatureIcon::ShieldCheck, ['en' => 'Careful handling', 'ru' => 'Бережная доставка', 'uz' => 'Ehtiyotkor yetkazish'], [
                        'en' => 'Secure packaging for documents, samples and fragile items.',
                        'ru' => 'Надёжная упаковка для документов, образцов и хрупких вещей.',
                        'uz' => 'Hujjatlar, namunalar va moʻrt buyumlar uchun ishonchli qadoq.',
                    ]),
                    $advantage(FeatureIcon::Tag, ['en' => 'Clear pricing', 'ru' => 'Понятные тарифы', 'uz' => 'Tushunarli tariflar'], [
                        'en' => 'Fixed rates by weight and destination, with no surprises.',
                        'ru' => 'Фиксированные тарифы по весу и направлению, без сюрпризов.',
                        'uz' => 'Ogʻirlik va yoʻnalish boʻyicha qatʼiy tariflar, kutilmagan holatlarsiz.',
                    ]),
                ],
                'quote_heading' => ['en' => 'Get a courier delivery quote within 2 hours.', 'ru' => 'Расчёт курьерской доставки за 2 часа.', 'uz' => 'Kuryerlik yetkazish narxini 2 soatda oling.'],
                'image' => $this->storeImage('news-trade-routes.jpg', 'solutions'),
                'show_on_home' => false,
                'is_active' => true,
            ],
            [
                'slug' => 'multimodal-logistics',
                'icon' => FeatureIcon::Layers,
                'title' => ['en' => 'Multimodal Logistics', 'ru' => 'Мультимодальная логистика', 'uz' => 'Multimodal logistika'],
                'description' => [
                    'en' => 'Combined road, rail, sea and air routes planned as one journey, with a single point of contact.',
                    'ru' => 'Комбинированные маршруты — авто, ж/д, море и авиа — как единая перевозка с одним контактным лицом.',
                    'uz' => 'Avtomobil, temir yoʻl, dengiz va havo yoʻnalishlari yagona tashuv sifatida, bitta masʼul shaxs bilan.',
                ],
                'image' => $this->storeImage('quote-truck.jpg', 'solutions'),
                'show_on_home' => true,
                'is_active' => false,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function brands(): array
    {
        return array_values(collect([
            'FRANCO' => 'brand-franco.png',
            'Superior Space' => 'brand-superior-space.png',
            'Strobe' => 'brand-strobe.png',
            'Sophia' => 'brand-sophia.png',
        ])->map(fn (string $logo, string $name): array => [
            'name' => $name,
            'logo' => $this->storeImage($logo, 'brands'),
        ])->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function advantages(): array
    {
        return [
            [
                'title' => ['en' => 'International experience', 'ru' => 'Международный опыт', 'uz' => 'Xalqaro tajriba'],
                'description' => [
                    'en' => 'Years of cross-border logistics experience across complex international routes.',
                    'ru' => 'Многолетний опыт трансграничной логистики на сложных международных маршрутах.',
                    'uz' => 'Murakkab xalqaro yoʻnalishlarda koʻp yillik transchegaraviy logistika tajribasi.',
                ],
                'icon' => AdvantageIcon::Route,
                'image' => $this->storeImage('advantage-experience.jpg', 'advantages'),
            ],
            [
                'title' => ['en' => 'Reliable partner network', 'ru' => 'Надёжная сеть партнёров', 'uz' => 'Ishonchli hamkorlar tarmogʻi'],
                'description' => [
                    'en' => 'Established relationships with carriers and agents across our operating markets.',
                    'ru' => 'Налаженные отношения с перевозчиками и агентами на всех наших рынках.',
                    'uz' => 'Faoliyat yuritadigan bozorlarimizdagi tashuvchilar va agentlar bilan mustahkam aloqalar.',
                ],
                'icon' => AdvantageIcon::Partner,
                'image' => $this->storeImage('advantage-partners.jpg', 'advantages'),
            ],
            [
                'title' => ['en' => 'End-to-end coordination', 'ru' => 'Координация от и до', 'uz' => 'Boshidan oxirigacha muvofiqlashtirish'],
                'description' => [
                    'en' => 'Transport, documentation, customs and delivery managed as one connected process.',
                    'ru' => 'Перевозка, документы, таможня и доставка — как единый связанный процесс.',
                    'uz' => 'Tashish, hujjatlar, bojxona va yetkazib berish yagona bogʻlangan jarayon sifatida.',
                ],
                'icon' => AdvantageIcon::Network,
                'image' => $this->storeImage('advantage-coordination.jpg', 'advantages'),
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
                'author_name' => 'Alex Morgan',
                'author_position' => [
                    'en' => 'Marketing Director, Northline Studio',
                    'ru' => 'Директор по маркетингу, Northline Studio',
                    'uz' => 'Marketing direktori, Northline Studio',
                ],
                'quote' => [
                    'en' => 'Working with EGS was a smooth experience from start to finish. The team understood our needs, listened to our feedback, and paid attention to every detail. The result was a thoughtful solution that felt true to our brand.',
                    'ru' => 'Работа с EGS прошла гладко от начала до конца. Команда поняла наши задачи, прислушивалась к обратной связи и внимательно относилась к каждой детали. В итоге мы получили продуманное решение, которое действительно подходит нашему бренду.',
                    'uz' => 'EGS bilan ishlash boshidan oxirigacha silliq kechdi. Jamoa ehtiyojlarimizni tushundi, fikrlarimizga quloq soldi va har bir tafsilotga eʼtibor berdi. Natijada brendimizga mos, puxta oʻylangan yechimga ega boʻldik.',
                ],
                'photo' => $this->storeImage('testimonial-alex-morgan.jpg', 'testimonials'),
            ],
            [
                'author_name' => 'Murat Demir',
                'author_position' => [
                    'en' => 'Procurement Director, Anatolia Machinery',
                    'ru' => 'Директор по закупкам, Anatolia Machinery',
                    'uz' => 'Xaridlar direktori, Anatolia Machinery',
                ],
                'quote' => [
                    'en' => 'We sent our first trucks from Istanbul to Tashkent with EGS a year ago. Since then every shipment has arrived on the promised day, and our manager tells us about each border crossing before we even think to ask.',
                    'ru' => 'Год назад мы отправили с EGS первые машины из Стамбула в Ташкент. С тех пор каждая поставка приходит в обещанный день, а менеджер сообщает о каждом пересечении границы раньше, чем мы успеваем спросить.',
                    'uz' => 'Bir yil oldin EGS bilan Istanbuldan Toshkentga birinchi mashinalarimizni joʻnatdik. Shundan beri har bir yuk vaʼda qilingan kuni yetib keladi, menejerimiz esa har bir chegaradan oʻtish haqida biz soʻrashga ulgurmasdan xabar beradi.',
                ],
                'photo' => $this->storeImage('testimonial-murat-demir.jpg', 'testimonials'),
            ],
            [
                'author_name' => 'Li Wei',
                'author_position' => [
                    'en' => 'Export Manager, Hongda Trading, Guangzhou',
                    'ru' => 'Менеджер по экспорту, Hongda Trading, Гуанчжоу',
                    'uz' => 'Eksport menejeri, Hongda Trading, Guanchjou',
                ],
                'quote' => [
                    'en' => 'Our goods leave Guangzhou for buyers all over Central Asia. EGS combines rail and road into one route, prepares every document in advance and gives us a fixed price — we now work with one partner instead of five.',
                    'ru' => 'Наши товары уходят из Гуанчжоу покупателям по всей Центральной Азии. EGS объединяет железную дорогу и авто в один маршрут, заранее готовит все документы и даёт фиксированную цену — теперь вместо пяти подрядчиков у нас один партнёр.',
                    'uz' => 'Mahsulotlarimiz Guanchjoudan butun Markaziy Osiyodagi xaridorlarga joʻnatiladi. EGS temir yoʻl va avtomobil tashuvini bitta yoʻnalishga birlashtiradi, barcha hujjatlarni oldindan tayyorlaydi va qatʼiy narx beradi — endi beshta pudratchi oʻrniga bitta hamkorimiz bor.',
                ],
                'photo' => $this->storeImage('testimonial-li-wei.jpg', 'testimonials'),
            ],
        ];
    }
}
