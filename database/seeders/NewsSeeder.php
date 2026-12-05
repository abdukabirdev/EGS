<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\PostCategory;
use Database\Seeders\Concerns\SeedsSiteContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Fills the news page, its categories and the articles.
 *
 * Safe to run again: settings only receive the keys they are missing, and the lists are only completed while their
 * tables hold nothing but seeded records (see {@see SeedsSiteContent::seedList()}), so content edited in the admin
 * panel is never overwritten or duplicated.
 */
class NewsSeeder extends Seeder
{
    use SeedsSiteContent;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings($this->settings());

        $this->seedList(PostCategory::class, $this->categories(), fn (PostCategory $category): string => $category->slug);
        $this->seedList(Post::class, $this->posts(), fn (Post $post): string => $post->slug);
    }

    /**
     * The settings groups, keyed by the group.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function settings(): array
    {
        return [
            'news_page' => [
                'intro' => [
                    'en' => 'Company news, route updates and practical guides from the EGS team.',
                    'ru' => 'Новости компании, изменения на маршрутах и практические гайды от команды EGS.',
                    'uz' => 'Kompaniya yangiliklari, yoʻnalishlardagi oʻzgarishlar va EGS jamoasidan amaliy qoʻllanmalar.',
                ],
                'title' => [
                    'en' => 'News & insights',
                    'ru' => 'Новости и аналитика',
                    'uz' => 'Yangiliklar va tahlillar',
                ],
                'cta_label' => [
                    'en' => 'Shipping on this route?',
                    'ru' => 'Везёте груз по этому маршруту?',
                    'uz' => 'Shu yoʻnalishda yuk tashiysizmi?',
                ],
                'cta_heading' => [
                    'en' => 'Get a quote for your route within 2 working hours.',
                    'ru' => 'Рассчитаем ваш маршрут за 2 рабочих часа.',
                    'uz' => 'Yoʻnalishingiz narxini 2 ish soatida hisoblaymiz.',
                ],
                'telegram_text' => [
                    'en' => 'Tariff changes, border delays and new routes — one short post a week.',
                    'ru' => 'Изменения тарифов, задержки на границах и новые маршруты — один короткий пост в неделю.',
                    'uz' => 'Tariflar oʻzgarishi, chegaralardagi kechikishlar va yangi yoʻnalishlar — haftada bitta qisqa post.',
                ],
                'telegram_heading' => [
                    'en' => 'Route updates and news in Telegram',
                    'ru' => 'Новости и изменения маршрутов в Telegram',
                    'uz' => 'Telegramda yoʻnalishlar va yangiliklar',
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function categories(): array
    {
        return [
            [
                'name' => [
                    'en' => 'Trade routes',
                    'ru' => 'Торговые маршруты',
                    'uz' => 'Savdo yoʻllari',
                ],
                'slug' => 'trade-routes',
                'sort_order' => 0,
            ],
            [
                'name' => [
                    'en' => 'Company news',
                    'ru' => 'Новости компании',
                    'uz' => 'Kompaniya yangiliklari',
                ],
                'slug' => 'company-news',
                'sort_order' => 0,
            ],
            [
                'name' => [
                    'en' => 'Shipping',
                    'ru' => 'Доставка',
                    'uz' => 'Yetkazib berish',
                ],
                'slug' => 'shipping',
                'sort_order' => 1,
            ],
            [
                'name' => [
                    'en' => 'Central Asia',
                    'ru' => 'Центральная Азия',
                    'uz' => 'Markaziy Osiyo',
                ],
                'slug' => 'central-asia',
                'sort_order' => 2,
            ],
            [
                'name' => [
                    'en' => 'Guides',
                    'ru' => 'Гайды',
                    'uz' => 'Qoʻllanmalar',
                ],
                'slug' => 'guides',
                'sort_order' => 4,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function posts(): array
    {
        $categories = PostCategory::query()->pluck('id', 'slug');

        return [
            [
                'title' => [
                    'en' => 'How changing trade routes are reshaping global logistics',
                    'ru' => 'Как меняющиеся торговые маршруты перестраивают мировую логистику',
                    'uz' => 'Oʻzgarayotgan savdo yoʻllari global logistikani qanday oʻzgartirmoqda',
                ],
                'slug' => 'how-changing-trade-routes-are-reshaping-global-logistics',
                'post_category_id' => $categories['trade-routes'] ?? null,
                'image' => $this->storeImage('news-trade-routes.jpg', 'posts'),
                'image_caption' => [
                    'en' => 'Road corridors through Central Asia now carry a growing share of China–Europe cargo.',
                    'ru' => 'Автомобильные коридоры через Центральную Азию перевозят всё большую долю грузов из Китая в Европу.',
                    'uz' => 'Markaziy Osiyo orqali oʻtadigan avtomobil yoʻlaklari Xitoy–Yevropa yuklarining tobora katta qismini tashimoqda.',
                ],
                'excerpt' => [
                    'en' => 'Disruptions at sea pushed shippers toward land corridors. Here is what the new map of trade means for companies in Central Asia — and how to keep delivery dates predictable.',
                    'ru' => 'Перебои на море подтолкнули грузоотправителей к сухопутным коридорам. Рассказываем, что новая карта торговли значит для компаний Центральной Азии и как сохранить предсказуемые сроки доставки.',
                    'uz' => 'Dengizdagi uzilishlar yuk joʻnatuvchilarni quruqlikdagi yoʻlaklarga yoʻnaltirdi. Savdoning yangi xaritasi Markaziy Osiyo kompaniyalari uchun nimani anglatishi va yetkazish muddatlarini qanday aniq saqlash haqida.',
                ],
                'content' => [
                    'en' => '<p>Over the past three years, global supply chains have been redrawn. Disruptions at sea, new sanctions regimes and rising freight rates pushed shippers to look for alternatives — and many of them found it on land.</p><p>Traditional routes through the Suez Canal and around the Cape of Good Hope are no longer the default choice. For many importers in Central Asia, Turkey and the Caucasus, combined road and rail routes now offer a more predictable alternative with transit times measured in days rather than weeks.</p><h2>A new map of trade</h2><p>The Trans-Caspian International Transport Route — often called the Middle Corridor — has seen container volumes grow several times over since 2022. Kazakhstan, Uzbekistan and Azerbaijan are investing in new terminals, rolling stock and digital border procedures to keep up with demand.</p><blockquote><p>“Our clients no longer ask which route is cheapest. They ask which one is most reliable — and how quickly we can switch if something changes.”</p><p>EGS Group team</p></blockquote><h2>What it means for shippers</h2><p>Flexibility is now worth as much as price. Working with a forwarder who can combine road, rail, sea and air — and re-route cargo mid-journey — protects delivery dates when conditions change. Clear documentation and early customs preparation matter more than ever on multi-border routes.</p><p>At EGS Group we plan every route with a backup, track cargo in real time and keep clients informed at every border crossing.</p>',
                    'ru' => '<p>За последние три года мировые цепочки поставок перерисовали заново. Перебои на море, новые санкционные режимы и рост ставок фрахта заставили грузоотправителей искать альтернативы — и многие нашли их на суше.</p><p>Традиционные маршруты через Суэцкий канал и вокруг мыса Доброй Надежды больше не выбор по умолчанию. Для многих импортёров Центральной Азии, Турции и Кавказа комбинированные автомобильные и железнодорожные маршруты стали более предсказуемой альтернативой со сроками в днях, а не неделях.</p><h2>Новая карта торговли</h2><p>Транскаспийский международный транспортный маршрут — его часто называют Средним коридором — с 2022 года увеличил объёмы контейнерных перевозок в несколько раз. Казахстан, Узбекистан и Азербайджан вкладываются в новые терминалы, подвижной состав и цифровые пограничные процедуры, чтобы успевать за спросом.</p><blockquote><p>«Клиенты больше не спрашивают, какой маршрут дешевле. Они спрашивают, какой надёжнее — и как быстро мы сможем переключиться, если что-то изменится».</p><p>Команда EGS Group</p></blockquote><h2>Что это значит для грузоотправителей</h2><p>Гибкость теперь стоит не меньше цены. Экспедитор, который умеет сочетать авто, ж/д, море и авиа и перенаправлять груз в пути, защищает сроки доставки, когда меняются условия. Чёткие документы и ранняя подготовка к таможне на маршрутах с несколькими границами важны как никогда.</p><p>В EGS Group мы строим каждый маршрут с запасным вариантом, отслеживаем груз в реальном времени и сообщаем клиентам о каждом пересечении границы.</p>',
                    'uz' => '<p>Soʻnggi uch yilda global taʼminot zanjirlari qaytadan chizildi. Dengizdagi uzilishlar, yangi sanksiya rejimlari va fraxt stavkalarining oʻsishi yuk joʻnatuvchilarni muqobil yoʻl izlashga majbur qildi — koʻpchilik uni quruqlikda topdi.</p><p>Suvaysh kanali va Yaxshi Umid burni orqali oʻtadigan anʼanaviy yoʻnalishlar endi odatiy tanlov emas. Markaziy Osiyo, Turkiya va Kavkazdagi koʻplab importchilar uchun avtomobil va temir yoʻlning kombinatsiyalangan yoʻnalishlari haftalarda emas, kunlarda oʻlchanadigan muddatli, ancha aniq muqobilga aylandi.</p><h2>Savdoning yangi xaritasi</h2><p>Transkaspiy xalqaro transport yoʻnalishi — uni koʻpincha Oʻrta yoʻlak deb atashadi — 2022 yildan beri konteyner hajmlarini bir necha barobar oshirdi. Qozogʻiston, Oʻzbekiston va Ozarbayjon talabga yetib borish uchun yangi terminallar, harakatlanuvchi tarkib va raqamli chegara tartiblariga sarmoya kiritmoqda.</p><blockquote><p>“Mijozlar endi qaysi yoʻnalish arzonroq ekanini soʻramaydi. Ular qaysi biri ishonchliroq ekanini — va biror narsa oʻzgarsa, qanchalik tez almashtira olishimizni soʻraydi.”</p><p>EGS Group jamoasi</p></blockquote><h2>Bu yuk joʻnatuvchilar uchun nimani anglatadi</h2><p>Moslashuvchanlik endi narxdan kam qadrlanmaydi. Avtomobil, temir yoʻl, dengiz va havo tashuvini birlashtira oladigan va yukni yoʻlda boshqa yoʻnalishga burib yubora oladigan ekspeditor sharoit oʻzgarganda yetkazish muddatlarini himoya qiladi. Bir necha chegarali yoʻnalishlarda aniq hujjatlar va bojxonaga erta tayyorgarlik har qachongidan muhim.</p><p>EGS Groupda har bir yoʻnalishni zaxira varianti bilan rejalashtiramiz, yukni real vaqtda kuzatamiz va mijozlarni har bir chegaradan oʻtishdan xabardor qilamiz.</p>',
                ],
                'is_published' => true,
                'is_featured' => true,
                'published_at' => Carbon::parse('2026-02-26 10:00'),
            ],
            [
                'title' => [
                    'en' => '2025 in review: more than 13,000 shipments',
                    'ru' => 'Итоги 2025 года: более 13 000 перевозок',
                    'uz' => '2025-yil yakunlari: 13 000 dan ortiq tashish',
                ],
                'slug' => 'egs-group-2025-in-review',
                'post_category_id' => $categories['company-news'] ?? null,
                'image' => $this->storeImage('egs-2025-in-review.jpg', 'posts'),
                'video' => $this->storeImage('egs-2025-in-review.mp4', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'Over the year EGS Group handled more than 13,000 shipments, the team grew to 150+ people and the network to 4 international and 12 regional offices.',
                    'ru' => 'За год EGS Group выполнила более 13 000 перевозок, команда выросла до 150+ человек, а сеть — до 4 международных и 12 региональных офисов.',
                    'uz' => 'Yil davomida EGS Group 13 000 dan ortiq tashishni amalga oshirdi, jamoa 150 kishidan oshdi, tarmoq esa 4 ta xalqaro va 12 ta hududiy ofisga yetdi.',
                ],
                'content' => [
                    'en' => '<p>2025 was the busiest year in the history of EGS Group. We handled more than 13,000 shipments — compared with about 5,000 in 2022, more than 9,000 in 2023 and more than 11,000 in 2024.</p><p>The team grew together with the volumes: today more than 150 people work at EGS Group, and the network includes 4 international and 12 regional offices. Russia and the CIS, China, Europe and Turkey remain our key directions.</p><p>Thank you to our clients and partners for their trust — in 2026 we keep developing our routes and service.</p>',
                    'ru' => '<p>2025 год стал самым насыщенным в истории EGS Group. Мы выполнили более 13 000 перевозок — для сравнения, в 2022 году их было около 5 000, в 2023-м — более 9 000, а в 2024-м — более 11 000.</p><p>Вместе с объёмами выросла и команда: сегодня в EGS Group работают более 150 человек, а сеть включает 4 международных и 12 региональных офисов. Ключевыми направлениями остаются Россия и страны СНГ, Китай, Европа и Турция.</p><p>Спасибо клиентам и партнёрам за доверие — в 2026 году продолжаем развивать маршруты и сервис.</p>',
                    'uz' => '<p>2025-yil EGS Group tarixidagi eng serqatnov yil boʻldi. Biz 13 000 dan ortiq tashishni amalga oshirdik — taqqoslash uchun, 2022-yilda ular 5 000 ga yaqin, 2023-yilda 9 000 dan ortiq, 2024-yilda esa 11 000 dan ortiq edi.</p><p>Hajmlar bilan birga jamoa ham oʻsdi: bugun EGS Groupda 150 dan ortiq kishi ishlaydi, tarmoq esa 4 ta xalqaro va 12 ta hududiy ofisni oʻz ichiga oladi. Rossiya va MDH davlatlari, Xitoy, Yevropa va Turkiya asosiy yoʻnalishlarimiz boʻlib qolmoqda.</p><p>Ishonchingiz uchun mijozlar va hamkorlarimizga rahmat — 2026-yilda yoʻnalishlar va xizmatimizni rivojlantirishda davom etamiz.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-02-24 10:00'),
            ],
            [
                'title' => [
                    'en' => 'Road, rail or sea: choosing the right route for your cargo',
                    'ru' => 'Авто, ж/д или море: как выбрать маршрут для вашего груза',
                    'uz' => 'Avtomobil, temir yoʻl yoki dengiz: yukingiz uchun toʻgʻri yoʻnalishni tanlash',
                ],
                'slug' => 'road-rail-or-sea-choosing-the-right-route-for-your-cargo',
                'post_category_id' => $categories['shipping'] ?? null,
                'image' => $this->storeImage('news-shipping.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'A practical comparison of cost, speed and reliability to help you choose the right mode.',
                    'ru' => 'Практичное сравнение стоимости, скорости и надёжности, которое поможет выбрать вид транспорта.',
                    'uz' => 'Transport turini tanlashga yordam beradigan narx, tezlik va ishonchlilikning amaliy taqqoslovi.',
                ],
                'content' => [
                    'en' => '<p>There is no single best way to ship — only the best way for a particular cargo, deadline and budget. Road freight is the most flexible and usually the fastest within 3,000 km. Rail wins on long Asia–Europe routes for full containers, while sea freight is still the cheapest per ton for large volumes that are not in a hurry.</p><p>Before you choose, list the dimensions and weight, the latest acceptable delivery date and whether the cargo needs special conditions. Send us these details and we will compare the options side by side.</p>',
                    'ru' => '<p>Универсально лучшего способа перевозки нет — есть лучший для конкретного груза, срока и бюджета. Автоперевозка самая гибкая и обычно самая быстрая на расстояниях до 3 000 км. Железная дорога выигрывает на длинных маршрутах Азия — Европа для полных контейнеров, а море по-прежнему дешевле всего за тонну для больших объёмов, которым некуда спешить.</p><p>Прежде чем выбирать, запишите габариты и вес, крайний срок доставки и нужны ли грузу особые условия. Пришлите нам эти данные — и мы сравним варианты рядом.</p>',
                    'uz' => '<p>Tashishning universal eng yaxshi usuli yoʻq — muayyan yuk, muddat va byudjet uchun eng yaxshisi bor. Avtomobil tashuvi eng moslashuvchan va odatda 3 000 km gacha masofada eng tez. Temir yoʻl toʻliq konteynerlar uchun Osiyo–Yevropa uzun yoʻnalishlarida yutadi, dengiz esa shoshilmaydigan katta hajmlar uchun hamon tonnasiga eng arzon.</p><p>Tanlashdan oldin oʻlcham va ogʻirlikni, eng kech yetkazish sanasini va yukka maxsus sharoit kerakligini yozib qoʻying. Ushbu maʼlumotlarni bizga yuboring — variantlarni yonma-yon solishtirib beramiz.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-02-20 11:59'),
            ],
            [
                'title' => [
                    'en' => 'Why Central Asia is becoming a key logistics corridor',
                    'ru' => 'Почему Центральная Азия становится ключевым логистическим коридором',
                    'uz' => 'Nega Markaziy Osiyo asosiy logistika yoʻlagiga aylanmoqda',
                ],
                'slug' => 'why-central-asia-is-becoming-a-key-logistics-corridor',
                'post_category_id' => $categories['central-asia'] ?? null,
                'image' => $this->storeImage('news-central-asia.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'New terminals, faster borders and growing volumes are putting the region on the global map.',
                    'ru' => 'Новые терминалы, более быстрые границы и растущие объёмы выводят регион на мировую карту.',
                    'uz' => 'Yangi terminallar, tezroq chegaralar va oʻsib borayotgan hajmlar mintaqani dunyo xaritasiga olib chiqmoqda.',
                ],
                'content' => [
                    'en' => '<p>Sitting between China, Europe, Russia and the Middle East, Central Asia has always been a crossroads. What is new is the infrastructure: dry ports in Khorgos and Navoi, new rail links and electronic queues at the borders are cutting days off transit times.</p><p>For shippers this means more route options and more competition between carriers — and a stronger case for planning cargo flows through the region rather than around it.</p>',
                    'ru' => '<p>Находясь между Китаем, Европой, Россией и Ближним Востоком, Центральная Азия всегда была перекрёстком. Новое — это инфраструктура: сухие порты в Хоргосе и Навои, новые железнодорожные линии и электронные очереди на границах сокращают сроки транзита на несколько дней.</p><p>Для грузоотправителей это больше вариантов маршрутов и больше конкуренции между перевозчиками — и весомый аргумент строить грузопотоки через регион, а не в обход него.</p>',
                    'uz' => '<p>Xitoy, Yevropa, Rossiya va Yaqin Sharq oʻrtasida joylashgan Markaziy Osiyo doim chorraha boʻlgan. Yangisi — infratuzilma: Xorgos va Navoiydagi quruq portlar, yangi temir yoʻl liniyalari va chegaralardagi elektron navbatlar tranzit muddatini bir necha kunga qisqartirmoqda.</p><p>Yuk joʻnatuvchilar uchun bu koʻproq yoʻnalish variantlari va tashuvchilar oʻrtasida koʻproq raqobat demakdir — va yuk oqimlarini mintaqani aylanib emas, u orqali qurish uchun jiddiy dalil.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-02-20 11:58'),
            ],
            [
                'title' => [
                    'en' => 'Zanjeer: the EGS Group digital platform',
                    'ru' => 'Zanjeer: собственная цифровая платформа EGS Group',
                    'uz' => 'Zanjeer: EGS Groupning oʻz raqamli platformasi',
                ],
                'slug' => 'zanjeer-the-egs-group-digital-platform',
                'post_category_id' => $categories['company-news'] ?? null,
                'image' => $this->storeImage('advantage-experience.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'CRM, TMS, finance, a corporate messenger and a driver app — every company process in one system.',
                    'ru' => 'CRM, TMS, финансы, корпоративный мессенджер и приложение для водителей — все процессы компании в одной системе.',
                    'uz' => 'CRM, TMS, moliya, korporativ messenjer va haydovchilar ilovasi — kompaniyaning barcha jarayonlari bitta tizimda.',
                ],
                'content' => [
                    'en' => '<p>Zanjeer is a platform EGS Group built for the needs of logistics companies and the specifics of the CIS region. It brings together CRM, TMS, accounting and finance, as well as our own corporate messenger.</p><p>Drivers have a dedicated app, and a multi-source tracking system shows where every shipment is in real time. Location updates and notifications run automatically, and an API lets us connect additional services.</p><p>For clients this means fewer calls and less waiting: your manager sees the status of every shipment at once and answers questions quickly.</p>',
                    'ru' => '<p>Zanjeer — платформа, которую EGS Group разработала под задачи логистических компаний и особенности региона СНГ. Она объединяет CRM, TMS, бухгалтерию и финансы, а также собственный корпоративный мессенджер.</p><p>Для водителей есть отдельное приложение, а многоисточниковая система отслеживания показывает положение каждого груза в реальном времени. Обновление локации и уведомления работают автоматически, а API позволяет подключать дополнительные сервисы.</p><p>Для клиентов это значит меньше звонков и ожиданий: менеджер сразу видит статус каждой перевозки и быстро отвечает на вопросы.</p>',
                    'uz' => '<p>Zanjeer — EGS Group logistika kompaniyalari ehtiyojlari va MDH mintaqasi xususiyatlarini hisobga olib ishlab chiqqan platforma. U CRM, TMS, buxgalteriya va moliyani, shuningdek oʻzimizning korporativ messenjerimizni birlashtiradi.</p><p>Haydovchilar uchun alohida ilova bor, koʻp manbali kuzatish tizimi esa har bir yukning joylashuvini real vaqtda koʻrsatadi. Joylashuvni yangilash va bildirishnomalar avtomatik ishlaydi, API esa qoʻshimcha xizmatlarni ulash imkonini beradi.</p><p>Mijozlar uchun bu kamroq qoʻngʻiroq va kutish demakdir: menejer har bir tashish holatini darhol koʻradi va savollarga tez javob beradi.</p>',
                ],
                'is_published' => true,
                'is_featured' => true,
                'published_at' => Carbon::parse('2026-02-09 10:00'),
            ],
            [
                'title' => [
                    'en' => 'CMR, TIR, EX-1: a simple guide to transport documents',
                    'ru' => 'CMR, TIR, EX-1: простой гид по транспортным документам',
                    'uz' => 'CMR, TIR, EX-1: transport hujjatlari boʻyicha oddiy qoʻllanma',
                ],
                'slug' => 'cmr-tir-ex-1-a-simple-guide-to-transport-documents',
                'post_category_id' => $categories['guides'] ?? null,
                'image' => $this->storeImage('news-central-asia.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'What each document does, who issues it and how to avoid delays at the border.',
                    'ru' => 'Зачем нужен каждый документ, кто его выдаёт и как избежать задержек на границе.',
                    'uz' => 'Har bir hujjat nima uchun kerak, uni kim beradi va chegarada kechikishning oldini qanday olish mumkin.',
                ],
                'content' => [
                    'en' => '<p>The CMR is the international consignment note for road freight: it confirms the contract of carriage and travels with the truck. A TIR carnet lets sealed cargo cross several borders with customs checks only at departure and destination. The EX-1 is the export declaration that proves goods have left the customs territory.</p><p>Most delays happen when invoice data, weights and descriptions differ between these documents. Our brokers check them against each other before the truck leaves.</p>',
                    'ru' => '<p>CMR — международная товарно-транспортная накладная для автоперевозок: она подтверждает договор перевозки и едет вместе с машиной. Книжка МДП (TIR) позволяет опломбированному грузу пересекать несколько границ с таможенным контролем только в начале и в конце пути. EX-1 — экспортная декларация, подтверждающая вывоз товара с таможенной территории.</p><p>Чаще всего задержки возникают, когда данные инвойса, вес и описание расходятся между документами. Наши брокеры сверяют их до выезда машины.</p>',
                    'uz' => '<p>CMR — avtomobil tashuvi uchun xalqaro yuk xati: u tashish shartnomasini tasdiqlaydi va mashina bilan birga yuradi. TIR kitobchasi plombalangan yukka bir necha chegaradan faqat yoʻl boshi va oxirida bojxona nazorati bilan oʻtish imkonini beradi. EX-1 — tovar bojxona hududidan chiqib ketganini tasdiqlovchi eksport deklaratsiyasi.</p><p>Koʻpincha kechikishlar invoys maʼlumotlari, ogʻirlik va tavsif hujjatlar oʻrtasida farq qilganda yuzaga keladi. Brokerlarimiz ularni mashina joʻnashidan oldin solishtirib chiqadi.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-02-03 10:00'),
            ],
            [
                'title' => [
                    'en' => 'Five ways to cut your freight costs without slowing down',
                    'ru' => 'Пять способов снизить расходы на перевозку без потери скорости',
                    'uz' => 'Tezlikni yoʻqotmasdan tashish xarajatlarini kamaytirishning besh usuli',
                ],
                'slug' => 'five-ways-to-cut-your-freight-costs-without-slowing-down',
                'post_category_id' => $categories['shipping'] ?? null,
                'image' => $this->storeImage('solution-road.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'Consolidation, flexible dates and the right Incoterms can save up to 20% on freight.',
                    'ru' => 'Консолидация, гибкие даты и правильные Инкотермс помогают сэкономить до 20% на перевозке.',
                    'uz' => 'Konsolidatsiya, moslashuvchan sanalar va toʻgʻri Inkoterms tashishda 20% gacha tejash imkonini beradi.',
                ],
                'content' => [
                    'en' => '<p>Consolidate small shipments into one truck or container; give your forwarder a delivery window instead of a fixed day; agree Incoterms that put each cost with the party that controls it; prepare documents before pickup to avoid demurrage; and plan regular volumes so we can book capacity in advance.</p><p>Each step saves only a few percent — together they can take a fifth off your freight bill.</p>',
                    'ru' => '<p>Объединяйте мелкие отправки в одну машину или контейнер; давайте экспедитору окно доставки вместо точной даты; согласуйте Инкотермс так, чтобы каждый расход нёс тот, кто им управляет; готовьте документы до забора груза, чтобы не платить за простой; планируйте регулярные объёмы, чтобы мы бронировали мощности заранее.</p><p>Каждый шаг экономит лишь несколько процентов — вместе они снимают пятую часть счёта за перевозку.</p>',
                    'uz' => '<p>Kichik joʻnatmalarni bitta mashina yoki konteynerga birlashtiring; ekspeditorga aniq kun oʻrniga yetkazish oraligʻini bering; har bir xarajatni uni boshqaradigan tomonga yuklaydigan Inkoterms kelishing; turib qolish uchun toʻlamaslik uchun hujjatlarni yuk olinishidan oldin tayyorlang; muntazam hajmlarni rejalashtiring, shunda biz quvvatni oldindan band qilamiz.</p><p>Har bir qadam bir necha foizni tejaydi — birgalikda ular tashish hisobining beshdan birini qisqartiradi.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-01-28 10:00'),
            ],
            [
                'title' => [
                    'en' => 'Clients recommend EGS Group',
                    'ru' => 'Клиенты рекомендуют EGS Group',
                    'uz' => 'Mijozlar EGS Groupni tavsiya qiladi',
                ],
                'slug' => 'clients-recommend-egs-group',
                'post_category_id' => $categories['company-news'] ?? null,
                'image' => $this->storeImage('egs-clients.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'Nestlé Food, Gorilla Energy and Humo-Impeks highlighted our speed, punctuality and cargo safety.',
                    'ru' => 'Nestlé Food, Gorilla Energy и Humo-Impeks отметили оперативность, соблюдение сроков и сохранность грузов.',
                    'uz' => 'Nestlé Food, Gorilla Energy va Humo-Impeks tezkorlik, muddatlarga rioya qilish va yuklarning saqlanishini taʼkidladi.',
                ],
                'content' => [
                    'en' => '<p>The result of our work is our clients’ trust and long-term cooperation. We recently received letters of thanks and recommendation from companies we work with.</p><p>Nestlé Food noted our prompt feedback, competitive rates, delivery on the agreed dates and support at every stage of transport. Gorilla Energy thanked the team for getting to work quickly when they urgently needed extra trucks and for providing the volume they required. Humo-Impeks, our partner for three years, highlighted precise timing, cargo safety and speed in non-standard tasks.</p><p>Thank you to our partners for their trust — it is the best measure of our work.</p>',
                    'ru' => '<p>Результат нашей работы — доверие клиентов и долгосрочное сотрудничество. Недавно мы получили благодарственные и рекомендательные письма от компаний, с которыми работаем.</p><p>Nestlé Food отметила оперативную обратную связь, конкурентоспособные ставки, соблюдение согласованных сроков доставки и сопровождение перевозок на всех этапах. Gorilla Energy поблагодарила команду за то, что в условиях срочной потребности в транспорте мы быстро подключились к работе и обеспечили нужный объём машин. Humo-Impeks, с которой мы работаем три года, выделила точное соблюдение сроков, сохранность грузов и оперативность в нестандартных задачах.</p><p>Спасибо партнёрам за доверие — для нас это лучшая оценка работы.</p>',
                    'uz' => '<p>Ishimiz natijasi — mijozlar ishonchi va uzoq muddatli hamkorlik. Yaqinda biz hamkorlik qilayotgan kompaniyalardan minnatdorchilik va tavsiya xatlarini oldik.</p><p>Nestlé Food tezkor aloqa, raqobatbardosh narxlar, kelishilgan yetkazish muddatlariga rioya qilish va tashishlarning barcha bosqichlarida kuzatib borishni qayd etdi. Gorilla Energy shoshilinch transport kerak boʻlganda tezda ishga kirishganimiz va kerakli miqdordagi mashinalarni taqdim etganimiz uchun jamoaga minnatdorchilik bildirdi. Uch yildan beri hamkorlik qilayotgan Humo-Impeks esa muddatlarga aniq rioya qilish, yuklarning saqlanishi va nostandart vazifalardagi tezkorlikni alohida taʼkidladi.</p><p>Ishonchingiz uchun hamkorlarimizga rahmat — bu biz uchun ishimizning eng yaxshi bahosi.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-01-21 10:00'),
            ],
            [
                'title' => [
                    'en' => 'The Middle Corridor in 2026: capacity, costs and timing',
                    'ru' => 'Средний коридор в 2026 году: мощности, стоимость и сроки',
                    'uz' => '2026 yilda Oʻrta yoʻlak: quvvat, narx va muddatlar',
                ],
                'slug' => 'the-middle-corridor-in-2026-capacity-costs-and-timing',
                'post_category_id' => $categories['trade-routes'] ?? null,
                'image' => $this->storeImage('quote-truck.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'Where capacity is growing, what transit really costs and how long it takes today.',
                    'ru' => 'Где растут мощности, сколько на самом деле стоит транзит и сколько он занимает сегодня.',
                    'uz' => 'Quvvat qayerda oʻsmoqda, tranzit aslida qancha turadi va bugun qancha vaqt oladi.',
                ],
                'content' => [
                    'en' => '<p>The route across Kazakhstan, the Caspian Sea, Azerbaijan and Georgia now takes 18–25 days from western China to Europe, with the Caspian ferry crossing still the main bottleneck. New ferries and the expansion of the Aktau and Alat ports are adding capacity this year.</p><p>Rates remain higher than the northern route but are far more stable — and for many clients predictability is worth the difference.</p>',
                    'ru' => '<p>Маршрут через Казахстан, Каспийское море, Азербайджан и Грузию сейчас занимает 18–25 дней от западного Китая до Европы, а главным узким местом остаётся паромная переправа через Каспий. Новые паромы и расширение портов Актау и Алят добавляют мощности уже в этом году.</p><p>Ставки выше, чем на северном маршруте, зато намного стабильнее — и для многих клиентов предсказуемость стоит этой разницы.</p>',
                    'uz' => '<p>Qozogʻiston, Kaspiy dengizi, Ozarbayjon va Gruziya orqali oʻtadigan yoʻnalish hozir gʻarbiy Xitoydan Yevropagacha 18–25 kun oladi, asosiy tor joy esa hamon Kaspiy orqali parom kechuvi. Yangi paromlar va Oqtov hamda Olat portlarining kengaytirilishi bu yil quvvat qoʻshmoqda.</p><p>Stavkalar shimoliy yoʻnalishdan yuqori, lekin ancha barqaror — koʻplab mijozlar uchun aniqlik bu farqga arziydi.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-01-15 10:00'),
            ],
            [
                'title' => [
                    'en' => 'How to prepare your cargo for international transport',
                    'ru' => 'Как подготовить груз к международной перевозке',
                    'uz' => 'Yukni xalqaro tashishga qanday tayyorlash kerak',
                ],
                'slug' => 'how-to-prepare-your-cargo-for-international-transport',
                'post_category_id' => $categories['guides'] ?? null,
                'image' => $this->storeImage('solution-road.jpg', 'posts'),
                'image_caption' => null,
                'excerpt' => [
                    'en' => 'Packaging, labelling and paperwork — a checklist for your first international shipment.',
                    'ru' => 'Упаковка, маркировка и документы — чек-лист для вашей первой международной перевозки.',
                    'uz' => 'Qadoqlash, markirovka va hujjatlar — birinchi xalqaro yukingiz uchun nazorat roʻyxati.',
                ],
                'content' => [
                    'en' => '<p>Pack goods for the roughest part of the journey, not the smoothest: use pallets and stretch film, protect corners and keep the weight evenly spread. Label every place with the consignee, the number of the place and handling marks.</p><p>Prepare the invoice, packing list and contract in advance and check that weights and descriptions match. Your manager will tell you which certificates the destination country requires.</p>',
                    'ru' => '<p>Упаковывайте груз в расчёте на самый тяжёлый участок пути, а не на самый лёгкий: используйте паллеты и стрейч-плёнку, защищайте углы и равномерно распределяйте вес. Маркируйте каждое место: получатель, номер места и манипуляционные знаки.</p><p>Заранее подготовьте инвойс, упаковочный лист и контракт и проверьте, что вес и описание совпадают. Менеджер подскажет, какие сертификаты требует страна назначения.</p>',
                    'uz' => '<p>Yukni yoʻlning eng yengil emas, eng ogʻir qismiga moʻljallab qadoqlang: paletlar va streych-plyonkadan foydalaning, burchaklarni himoya qiling va ogʻirlikni teng taqsimlang. Har bir joyni markirovka qiling: qabul qiluvchi, joy raqami va ehtiyot belgilari.</p><p>Invoys, qadoqlash varaqasi va shartnomani oldindan tayyorlang hamda ogʻirlik va tavsif mos kelishini tekshiring. Menejer manzil davlati qaysi sertifikatlarni talab qilishini aytib beradi.</p>',
                ],
                'is_published' => true,
                'is_featured' => false,
                'published_at' => Carbon::parse('2026-01-08 10:00'),
            ],
        ];
    }
}
