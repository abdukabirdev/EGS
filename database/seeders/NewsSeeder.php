<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\PostCategory;
use Database\Seeders\Concerns\SeedsSiteContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Fills the news page with the rubrics and articles of the approved design (EN) and their RU / UZ translations.
 *
 * Safe to run again, like {@see HomePageSeeder}.
 */
class NewsSeeder extends Seeder
{
    use SeedsSiteContent;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings(['news_page' => $this->newsPage()]);

        $this->seedList(PostCategory::class, $this->ordered($this->categories()), fn (PostCategory $category): string => $category->slug);
        $this->seedList(Post::class, $this->posts(), fn (Post $post): string => $post->slug);
    }

    /**
     * @return array<string, mixed>
     */
    protected function newsPage(): array
    {
        return [
            'title' => ['en' => 'News & insights', 'ru' => 'Новости и аналитика', 'uz' => 'Yangiliklar va tahlillar'],
            'intro' => [
                'en' => 'Company news, route updates and practical guides from the EGS team.',
                'ru' => 'Новости компании, изменения на маршрутах и практические гайды от команды EGS.',
                'uz' => 'Kompaniya yangiliklari, yoʻnalishlardagi oʻzgarishlar va EGS jamoasidan amaliy qoʻllanmalar.',
            ],
            'telegram_heading' => ['en' => 'Route updates and news in Telegram', 'ru' => 'Новости и изменения маршрутов в Telegram', 'uz' => 'Telegramda yoʻnalishlar va yangiliklar'],
            'telegram_text' => [
                'en' => 'Tariff changes, border delays and new routes — one short post a week.',
                'ru' => 'Изменения тарифов, задержки на границах и новые маршруты — один короткий пост в неделю.',
                'uz' => 'Tariflar oʻzgarishi, chegaralardagi kechikishlar va yangi yoʻnalishlar — haftada bitta qisqa post.',
            ],
            'cta_label' => ['en' => 'Shipping on this route?', 'ru' => 'Везёте груз по этому маршруту?', 'uz' => 'Shu yoʻnalishda yuk tashiysizmi?'],
            'cta_heading' => [
                'en' => 'Get a quote for your route within 2 hours.',
                'ru' => 'Рассчитаем ваш маршрут за 2 часа.',
                'uz' => 'Yoʻnalishingiz narxini 2 soatda hisoblaymiz.',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function categories(): array
    {
        return [
            ['slug' => 'company-news', 'name' => ['en' => 'Company news', 'ru' => 'Новости компании', 'uz' => 'Kompaniya yangiliklari']],
            ['slug' => 'trade-routes', 'name' => ['en' => 'Trade routes', 'ru' => 'Торговые маршруты', 'uz' => 'Savdo yoʻllari']],
            ['slug' => 'shipping', 'name' => ['en' => 'Shipping', 'ru' => 'Доставка', 'uz' => 'Yetkazib berish']],
            ['slug' => 'central-asia', 'name' => ['en' => 'Central Asia', 'ru' => 'Центральная Азия', 'uz' => 'Markaziy Osiyo']],
            ['slug' => 'guides', 'name' => ['en' => 'Guides', 'ru' => 'Гайды', 'uz' => 'Qoʻllanmalar']],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function posts(): array
    {
        $categories = PostCategory::query()->pluck('id', 'slug');
        $post = fn (string $slug, string $category, string $image, string $date, array $title, array $excerpt, array $content, bool $featured = false, ?array $caption = null): array => [
            'slug' => $slug,
            'post_category_id' => $categories[$category] ?? null,
            'image' => $this->storeImage($image, 'posts'),
            'image_caption' => $caption,
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => $content,
            'is_published' => true,
            'is_featured' => $featured,
            'published_at' => Carbon::parse("{$date} 10:00"),
        ];

        return [
            $post('how-changing-trade-routes-are-reshaping-global-logistics', 'trade-routes', 'news-trade-routes.jpg', '2026-02-26', [
                'en' => 'How changing trade routes are reshaping global logistics',
                'ru' => 'Как меняющиеся торговые маршруты перестраивают мировую логистику',
                'uz' => 'Oʻzgarayotgan savdo yoʻllari global logistikani qanday oʻzgartirmoqda',
            ], [
                'en' => 'Disruptions at sea pushed shippers toward land corridors. Here is what the new map of trade means for companies in Central Asia — and how to keep delivery dates predictable.',
                'ru' => 'Перебои на море подтолкнули грузоотправителей к сухопутным коридорам. Рассказываем, что новая карта торговли значит для компаний Центральной Азии и как сохранить предсказуемые сроки доставки.',
                'uz' => 'Dengizdagi uzilishlar yuk joʻnatuvchilarni quruqlikdagi yoʻlaklarga yoʻnaltirdi. Savdoning yangi xaritasi Markaziy Osiyo kompaniyalari uchun nimani anglatishi va yetkazish muddatlarini qanday aniq saqlash haqida.',
            ], [
                'en' => '<p>Over the past three years, global supply chains have been redrawn. Disruptions at sea, new sanctions regimes and rising freight rates pushed shippers to look for alternatives — and many of them found it on land.</p>'
                    .'<p>Traditional routes through the Suez Canal and around the Cape of Good Hope are no longer the default choice. For many importers in Central Asia, Turkey and the Caucasus, combined road and rail routes now offer a more predictable alternative with transit times measured in days rather than weeks.</p>'
                    .'<h2>A new map of trade</h2>'
                    .'<p>The Trans-Caspian International Transport Route — often called the Middle Corridor — has seen container volumes grow several times over since 2022. Kazakhstan, Uzbekistan and Azerbaijan are investing in new terminals, rolling stock and digital border procedures to keep up with demand.</p>'
                    .'<blockquote><p>“Our clients no longer ask which route is cheapest. They ask which one is most reliable — and how quickly we can switch if something changes.”</p><p>Timur Abdullaev, Head of International Freight</p></blockquote>'
                    .'<h2>What it means for shippers</h2>'
                    .'<p>Flexibility is now worth as much as price. Working with a forwarder who can combine road, rail, sea and air — and re-route cargo mid-journey — protects delivery dates when conditions change. Clear documentation and early customs preparation matter more than ever on multi-border routes.</p>'
                    .'<p>At EGS Group we plan every route with a backup, track cargo in real time and keep clients informed at every border crossing.</p>',
                'ru' => '<p>За последние три года мировые цепочки поставок перерисовали заново. Перебои на море, новые санкционные режимы и рост ставок фрахта заставили грузоотправителей искать альтернативы — и многие нашли их на суше.</p>'
                    .'<p>Традиционные маршруты через Суэцкий канал и вокруг мыса Доброй Надежды больше не выбор по умолчанию. Для многих импортёров Центральной Азии, Турции и Кавказа комбинированные автомобильные и железнодорожные маршруты стали более предсказуемой альтернативой со сроками в днях, а не неделях.</p>'
                    .'<h2>Новая карта торговли</h2>'
                    .'<p>Транскаспийский международный транспортный маршрут — его часто называют Средним коридором — с 2022 года увеличил объёмы контейнерных перевозок в несколько раз. Казахстан, Узбекистан и Азербайджан вкладываются в новые терминалы, подвижной состав и цифровые пограничные процедуры, чтобы успевать за спросом.</p>'
                    .'<blockquote><p>«Клиенты больше не спрашивают, какой маршрут дешевле. Они спрашивают, какой надёжнее — и как быстро мы сможем переключиться, если что-то изменится».</p><p>Тимур Абдуллаев, руководитель международных перевозок</p></blockquote>'
                    .'<h2>Что это значит для грузоотправителей</h2>'
                    .'<p>Гибкость теперь стоит не меньше цены. Экспедитор, который умеет сочетать авто, ж/д, море и авиа и перенаправлять груз в пути, защищает сроки доставки, когда меняются условия. Чёткие документы и ранняя подготовка к таможне на маршрутах с несколькими границами важны как никогда.</p>'
                    .'<p>В EGS Group мы строим каждый маршрут с запасным вариантом, отслеживаем груз в реальном времени и сообщаем клиентам о каждом пересечении границы.</p>',
                'uz' => '<p>Soʻnggi uch yilda global taʼminot zanjirlari qaytadan chizildi. Dengizdagi uzilishlar, yangi sanksiya rejimlari va fraxt stavkalarining oʻsishi yuk joʻnatuvchilarni muqobil yoʻl izlashga majbur qildi — koʻpchilik uni quruqlikda topdi.</p>'
                    .'<p>Suvaysh kanali va Yaxshi Umid burni orqali oʻtadigan anʼanaviy yoʻnalishlar endi odatiy tanlov emas. Markaziy Osiyo, Turkiya va Kavkazdagi koʻplab importchilar uchun avtomobil va temir yoʻlning kombinatsiyalangan yoʻnalishlari haftalarda emas, kunlarda oʻlchanadigan muddatli, ancha aniq muqobilga aylandi.</p>'
                    .'<h2>Savdoning yangi xaritasi</h2>'
                    .'<p>Transkaspiy xalqaro transport yoʻnalishi — uni koʻpincha Oʻrta yoʻlak deb atashadi — 2022 yildan beri konteyner hajmlarini bir necha barobar oshirdi. Qozogʻiston, Oʻzbekiston va Ozarbayjon talabga yetib borish uchun yangi terminallar, harakatlanuvchi tarkib va raqamli chegara tartiblariga sarmoya kiritmoqda.</p>'
                    .'<blockquote><p>“Mijozlar endi qaysi yoʻnalish arzonroq ekanini soʻramaydi. Ular qaysi biri ishonchliroq ekanini — va biror narsa oʻzgarsa, qanchalik tez almashtira olishimizni soʻraydi.”</p><p>Timur Abdullaev, xalqaro tashuvlar boʻlimi rahbari</p></blockquote>'
                    .'<h2>Bu yuk joʻnatuvchilar uchun nimani anglatadi</h2>'
                    .'<p>Moslashuvchanlik endi narxdan kam qadrlanmaydi. Avtomobil, temir yoʻl, dengiz va havo tashuvini birlashtira oladigan va yukni yoʻlda boshqa yoʻnalishga burib yubora oladigan ekspeditor sharoit oʻzgarganda yetkazish muddatlarini himoya qiladi. Bir necha chegarali yoʻnalishlarda aniq hujjatlar va bojxonaga erta tayyorgarlik har qachongidan muhim.</p>'
                    .'<p>EGS Groupda har bir yoʻnalishni zaxira varianti bilan rejalashtiramiz, yukni real vaqtda kuzatamiz va mijozlarni har bir chegaradan oʻtishdan xabardor qilamiz.</p>',
            ], true, [
                'en' => 'Road corridors through Central Asia now carry a growing share of China–Europe cargo.',
                'ru' => 'Автомобильные коридоры через Центральную Азию перевозят всё большую долю грузов из Китая в Европу.',
                'uz' => 'Markaziy Osiyo orqali oʻtadigan avtomobil yoʻlaklari Xitoy–Yevropa yuklarining tobora katta qismini tashimoqda.',
            ]),
            $post('egs-group-at-translogistica-uzbekistan-2026', 'company-news', 'about-team.jpg', '2026-02-24', [
                'en' => 'EGS Group at TransLogistica Uzbekistan 2026',
                'ru' => 'EGS Group на выставке TransLogistica Uzbekistan 2026',
                'uz' => 'EGS Group TransLogistica Uzbekistan 2026 koʻrgazmasida',
            ], [
                'en' => 'Our team met 300+ partners and clients at the region’s largest logistics exhibition in Tashkent.',
                'ru' => 'Наша команда встретилась с 300+ партнёрами и клиентами на крупнейшей логистической выставке региона в Ташкенте.',
                'uz' => 'Jamoamiz Toshkentdagi mintaqaning eng yirik logistika koʻrgazmasida 300 dan ortiq hamkor va mijoz bilan uchrashdi.',
            ], [
                'en' => '<p>Three days, hundreds of conversations and a stand that never stayed empty: TransLogistica Uzbekistan 2026 brought together carriers, terminals and shippers from across Central Asia, China, Turkey and Europe.</p><p>We presented our new multimodal routes through the Middle Corridor and the client portal with real-time tracking, and signed partnership agreements with two rail operators and a customs terminal in Tashkent.</p><p>Thank you to everyone who stopped by — your manager will follow up on every request we received at the stand.</p>',
                'ru' => '<p>Три дня, сотни разговоров и стенд, который ни минуты не пустовал: TransLogistica Uzbekistan 2026 собрала перевозчиков, терминалы и грузоотправителей из Центральной Азии, Китая, Турции и Европы.</p><p>Мы представили новые мультимодальные маршруты через Средний коридор и личный кабинет с отслеживанием в реальном времени, а также подписали соглашения о партнёрстве с двумя ж/д операторами и таможенным терминалом в Ташкенте.</p><p>Спасибо всем, кто заглянул к нам, — менеджер свяжется по каждой заявке, полученной на стенде.</p>',
                'uz' => '<p>Uch kun, yuzlab suhbatlar va bir daqiqa ham boʻsh qolmagan stend: TransLogistica Uzbekistan 2026 Markaziy Osiyo, Xitoy, Turkiya va Yevropadan tashuvchilar, terminallar va yuk joʻnatuvchilarni bir joyga toʻpladi.</p><p>Biz Oʻrta yoʻlak orqali yangi multimodal yoʻnalishlarimizni va real vaqtda kuzatiladigan shaxsiy kabinetni taqdim etdik, ikki temir yoʻl operatori va Toshkentdagi bojxona terminali bilan hamkorlik shartnomalarini imzoladik.</p><p>Bizga tashrif buyurgan barchaga rahmat — stendda olingan har bir soʻrov boʻyicha menejer siz bilan bogʻlanadi.</p>',
            ]),
            $post('road-rail-or-sea-choosing-the-right-route-for-your-cargo', 'shipping', 'news-shipping.jpg', '2026-02-19', [
                'en' => 'Road, rail or sea: choosing the right route for your cargo',
                'ru' => 'Авто, ж/д или море: как выбрать маршрут для вашего груза',
                'uz' => 'Avtomobil, temir yoʻl yoki dengiz: yukingiz uchun toʻgʻri yoʻnalishni tanlash',
            ], [
                'en' => 'A practical comparison of cost, speed and reliability to help you choose the right mode.',
                'ru' => 'Практичное сравнение стоимости, скорости и надёжности, которое поможет выбрать вид транспорта.',
                'uz' => 'Transport turini tanlashga yordam beradigan narx, tezlik va ishonchlilikning amaliy taqqoslovi.',
            ], [
                'en' => '<p>There is no single best way to ship — only the best way for a particular cargo, deadline and budget. Road freight is the most flexible and usually the fastest within 3,000 km. Rail wins on long Asia–Europe routes for full containers, while sea freight is still the cheapest per ton for large volumes that are not in a hurry.</p><p>Before you choose, list the dimensions and weight, the latest acceptable delivery date and whether the cargo needs special conditions. Send us these details and we will compare the options side by side.</p>',
                'ru' => '<p>Универсально лучшего способа перевозки нет — есть лучший для конкретного груза, срока и бюджета. Автоперевозка самая гибкая и обычно самая быстрая на расстояниях до 3 000 км. Железная дорога выигрывает на длинных маршрутах Азия — Европа для полных контейнеров, а море по-прежнему дешевле всего за тонну для больших объёмов, которым некуда спешить.</p><p>Прежде чем выбирать, запишите габариты и вес, крайний срок доставки и нужны ли грузу особые условия. Пришлите нам эти данные — и мы сравним варианты рядом.</p>',
                'uz' => '<p>Tashishning universal eng yaxshi usuli yoʻq — muayyan yuk, muddat va byudjet uchun eng yaxshisi bor. Avtomobil tashuvi eng moslashuvchan va odatda 3 000 km gacha masofada eng tez. Temir yoʻl toʻliq konteynerlar uchun Osiyo–Yevropa uzun yoʻnalishlarida yutadi, dengiz esa shoshilmaydigan katta hajmlar uchun hamon tonnasiga eng arzon.</p><p>Tanlashdan oldin oʻlcham va ogʻirlikni, eng kech yetkazish sanasini va yukka maxsus sharoit kerakligini yozib qoʻying. Ushbu maʼlumotlarni bizga yuboring — variantlarni yonma-yon solishtirib beramiz.</p>',
            ]),
            $post('why-central-asia-is-becoming-a-key-logistics-corridor', 'central-asia', 'news-central-asia.jpg', '2026-02-14', [
                'en' => 'Why Central Asia is becoming a key logistics corridor',
                'ru' => 'Почему Центральная Азия становится ключевым логистическим коридором',
                'uz' => 'Nega Markaziy Osiyo asosiy logistika yoʻlagiga aylanmoqda',
            ], [
                'en' => 'New terminals, faster borders and growing volumes are putting the region on the global map.',
                'ru' => 'Новые терминалы, более быстрые границы и растущие объёмы выводят регион на мировую карту.',
                'uz' => 'Yangi terminallar, tezroq chegaralar va oʻsib borayotgan hajmlar mintaqani dunyo xaritasiga olib chiqmoqda.',
            ], [
                'en' => '<p>Sitting between China, Europe, Russia and the Middle East, Central Asia has always been a crossroads. What is new is the infrastructure: dry ports in Khorgos and Navoi, new rail links and electronic queues at the borders are cutting days off transit times.</p><p>For shippers this means more route options and more competition between carriers — and a stronger case for planning cargo flows through the region rather than around it.</p>',
                'ru' => '<p>Находясь между Китаем, Европой, Россией и Ближним Востоком, Центральная Азия всегда была перекрёстком. Новое — это инфраструктура: сухие порты в Хоргосе и Навои, новые железнодорожные линии и электронные очереди на границах сокращают сроки транзита на несколько дней.</p><p>Для грузоотправителей это больше вариантов маршрутов и больше конкуренции между перевозчиками — и весомый аргумент строить грузопотоки через регион, а не в обход него.</p>',
                'uz' => '<p>Xitoy, Yevropa, Rossiya va Yaqin Sharq oʻrtasida joylashgan Markaziy Osiyo doim chorraha boʻlgan. Yangisi — infratuzilma: Xorgos va Navoiydagi quruq portlar, yangi temir yoʻl liniyalari va chegaralardagi elektron navbatlar tranzit muddatini bir necha kunga qisqartirmoqda.</p><p>Yuk joʻnatuvchilar uchun bu koʻproq yoʻnalish variantlari va tashuvchilar oʻrtasida koʻproq raqobat demakdir — va yuk oqimlarini mintaqani aylanib emas, u orqali qurish uchun jiddiy dalil.</p>',
            ]),
            $post('egs-group-opens-a-new-consolidation-warehouse-in-tashkent', 'company-news', 'advantage-experience.jpg', '2026-02-09', [
                'en' => 'EGS Group opens a new consolidation warehouse in Tashkent',
                'ru' => 'EGS Group открывает новый консолидационный склад в Ташкенте',
                'uz' => 'EGS Group Toshkentda yangi konsolidatsiya omborini ochdi',
            ], [
                'en' => 'A 4,000 m² bonded warehouse near Tashkent airport speeds up consolidation and customs.',
                'ru' => 'Таможенный склад площадью 4 000 м² рядом с аэропортом Ташкента ускоряет консолидацию и таможенное оформление.',
                'uz' => 'Toshkent aeroporti yaqinidagi 4 000 m² maydonli bojxona ombori konsolidatsiya va bojxona rasmiylashtiruvini tezlashtiradi.',
            ], [
                'en' => '<p>Our new bonded warehouse near Tashkent International Airport is open. With 4,000 m² of storage, a temperature-controlled zone and a customs post on site, it lets us consolidate LTL and air cargo and clear it without moving the goods twice.</p><p>Clients can now store cargo under customs control, split shipments for different buyers and pick up goods the same day they are cleared.</p>',
                'ru' => '<p>Открылся наш новый таможенный склад рядом с международным аэропортом Ташкента. 4 000 м² площадей, зона с температурным режимом и таможенный пост на месте позволяют консолидировать сборные и авиагрузы и оформлять их без лишних перемещений.</p><p>Теперь клиенты могут хранить грузы под таможенным контролем, делить партии для разных покупателей и забирать товар в день выпуска.</p>',
                'uz' => '<p>Toshkent xalqaro aeroporti yaqinida yangi bojxona omborimiz ochildi. 4 000 m² maydon, harorat rejimli hudud va joyidagi bojxona posti yigʻma va havo yuklarini konsolidatsiya qilish hamda ularni ortiqcha koʻchirmasdan rasmiylashtirish imkonini beradi.</p><p>Endi mijozlar yuklarni bojxona nazorati ostida saqlashi, turli xaridorlar uchun partiyalarni boʻlishi va tovarni chiqarilgan kuniyoq olib ketishi mumkin.</p>',
            ]),
            $post('cmr-tir-ex-1-a-simple-guide-to-transport-documents', 'guides', 'news-central-asia.jpg', '2026-02-03', [
                'en' => 'CMR, TIR, EX-1: a simple guide to transport documents',
                'ru' => 'CMR, TIR, EX-1: простой гид по транспортным документам',
                'uz' => 'CMR, TIR, EX-1: transport hujjatlari boʻyicha oddiy qoʻllanma',
            ], [
                'en' => 'What each document does, who issues it and how to avoid delays at the border.',
                'ru' => 'Зачем нужен каждый документ, кто его выдаёт и как избежать задержек на границе.',
                'uz' => 'Har bir hujjat nima uchun kerak, uni kim beradi va chegarada kechikishning oldini qanday olish mumkin.',
            ], [
                'en' => '<p>The CMR is the international consignment note for road freight: it confirms the contract of carriage and travels with the truck. A TIR carnet lets sealed cargo cross several borders with customs checks only at departure and destination. The EX-1 is the export declaration that proves goods have left the customs territory.</p><p>Most delays happen when invoice data, weights and descriptions differ between these documents. Our brokers check them against each other before the truck leaves.</p>',
                'ru' => '<p>CMR — международная товарно-транспортная накладная для автоперевозок: она подтверждает договор перевозки и едет вместе с машиной. Книжка МДП (TIR) позволяет опломбированному грузу пересекать несколько границ с таможенным контролем только в начале и в конце пути. EX-1 — экспортная декларация, подтверждающая вывоз товара с таможенной территории.</p><p>Чаще всего задержки возникают, когда данные инвойса, вес и описание расходятся между документами. Наши брокеры сверяют их до выезда машины.</p>',
                'uz' => '<p>CMR — avtomobil tashuvi uchun xalqaro yuk xati: u tashish shartnomasini tasdiqlaydi va mashina bilan birga yuradi. TIR kitobchasi plombalangan yukka bir necha chegaradan faqat yoʻl boshi va oxirida bojxona nazorati bilan oʻtish imkonini beradi. EX-1 — tovar bojxona hududidan chiqib ketganini tasdiqlovchi eksport deklaratsiyasi.</p><p>Koʻpincha kechikishlar invoys maʼlumotlari, ogʻirlik va tavsif hujjatlar oʻrtasida farq qilganda yuzaga keladi. Brokerlarimiz ularni mashina joʻnashidan oldin solishtirib chiqadi.</p>',
            ]),
            $post('five-ways-to-cut-your-freight-costs-without-slowing-down', 'shipping', 'solution-road.jpg', '2026-01-28', [
                'en' => 'Five ways to cut your freight costs without slowing down',
                'ru' => 'Пять способов снизить расходы на перевозку без потери скорости',
                'uz' => 'Tezlikni yoʻqotmasdan tashish xarajatlarini kamaytirishning besh usuli',
            ], [
                'en' => 'Consolidation, flexible dates and the right Incoterms can save up to 20% on freight.',
                'ru' => 'Консолидация, гибкие даты и правильные Инкотермс помогают сэкономить до 20% на перевозке.',
                'uz' => 'Konsolidatsiya, moslashuvchan sanalar va toʻgʻri Inkoterms tashishda 20% gacha tejash imkonini beradi.',
            ], [
                'en' => '<p>Consolidate small shipments into one truck or container; give your forwarder a delivery window instead of a fixed day; agree Incoterms that put each cost with the party that controls it; prepare documents before pickup to avoid demurrage; and plan regular volumes so we can book capacity in advance.</p><p>Each step saves only a few percent — together they can take a fifth off your freight bill.</p>',
                'ru' => '<p>Объединяйте мелкие отправки в одну машину или контейнер; давайте экспедитору окно доставки вместо точной даты; согласуйте Инкотермс так, чтобы каждый расход нёс тот, кто им управляет; готовьте документы до забора груза, чтобы не платить за простой; планируйте регулярные объёмы, чтобы мы бронировали мощности заранее.</p><p>Каждый шаг экономит лишь несколько процентов — вместе они снимают пятую часть счёта за перевозку.</p>',
                'uz' => '<p>Kichik joʻnatmalarni bitta mashina yoki konteynerga birlashtiring; ekspeditorga aniq kun oʻrniga yetkazish oraligʻini bering; har bir xarajatni uni boshqaradigan tomonga yuklaydigan Inkoterms kelishing; turib qolish uchun toʻlamaslik uchun hujjatlarni yuk olinishidan oldin tayyorlang; muntazam hajmlarni rejalashtiring, shunda biz quvvatni oldindan band qilamiz.</p><p>Har bir qadam bir necha foizni tejaydi — birgalikda ular tashish hisobining beshdan birini qisqartiradi.</p>',
            ]),
            $post('egs-joins-fiata-what-it-means-for-our-clients', 'company-news', 'advantage-partners.jpg', '2026-01-21', [
                'en' => 'EGS joins FIATA: what it means for our clients',
                'ru' => 'EGS вступила в FIATA: что это значит для клиентов',
                'uz' => 'EGS FIATAga aʼzo boʻldi: bu mijozlar uchun nimani anglatadi',
            ], [
                'en' => 'Membership gives clients extra protection and access to a global network of vetted partners.',
                'ru' => 'Членство даёт клиентам дополнительную защиту и доступ к мировой сети проверенных партнёров.',
                'uz' => 'Aʼzolik mijozlarga qoʻshimcha himoya va tekshirilgan hamkorlarning global tarmogʻidan foydalanish imkonini beradi.',
            ], [
                'en' => '<p>EGS Group is now a member of FIATA, the International Federation of Freight Forwarders Associations. Membership confirms that we work to international standards of freight forwarding and liability.</p><p>For clients it means FIATA documents such as the FBL bill of lading, clear rules if something goes wrong, and access to vetted forwarders in more than 150 countries.</p>',
                'ru' => '<p>EGS Group стала членом FIATA — Международной федерации экспедиторских ассоциаций. Членство подтверждает, что мы работаем по международным стандартам экспедирования и ответственности.</p><p>Для клиентов это документы FIATA, например коносамент FBL, понятные правила на случай проблем и доступ к проверенным экспедиторам более чем в 150 странах.</p>',
                'uz' => '<p>EGS Group FIATA — Xalqaro ekspeditorlik assotsiatsiyalari federatsiyasi aʼzosi boʻldi. Aʼzolik ekspeditorlik va javobgarlikning xalqaro standartlari asosida ishlashimizni tasdiqlaydi.</p><p>Mijozlar uchun bu FBL konosamenti kabi FIATA hujjatlari, muammo yuzaga kelganda aniq qoidalar va 150 dan ortiq davlatdagi tekshirilgan ekspeditorlardan foydalanish imkonini anglatadi.</p>',
            ]),
            $post('the-middle-corridor-in-2026-capacity-costs-and-timing', 'trade-routes', 'quote-truck.jpg', '2026-01-15', [
                'en' => 'The Middle Corridor in 2026: capacity, costs and timing',
                'ru' => 'Средний коридор в 2026 году: мощности, стоимость и сроки',
                'uz' => '2026 yilda Oʻrta yoʻlak: quvvat, narx va muddatlar',
            ], [
                'en' => 'Where capacity is growing, what transit really costs and how long it takes today.',
                'ru' => 'Где растут мощности, сколько на самом деле стоит транзит и сколько он занимает сегодня.',
                'uz' => 'Quvvat qayerda oʻsmoqda, tranzit aslida qancha turadi va bugun qancha vaqt oladi.',
            ], [
                'en' => '<p>The route across Kazakhstan, the Caspian Sea, Azerbaijan and Georgia now takes 18–25 days from western China to Europe, with the Caspian ferry crossing still the main bottleneck. New ferries and the expansion of the Aktau and Alat ports are adding capacity this year.</p><p>Rates remain higher than the northern route but are far more stable — and for many clients predictability is worth the difference.</p>',
                'ru' => '<p>Маршрут через Казахстан, Каспийское море, Азербайджан и Грузию сейчас занимает 18–25 дней от западного Китая до Европы, а главным узким местом остаётся паромная переправа через Каспий. Новые паромы и расширение портов Актау и Алят добавляют мощности уже в этом году.</p><p>Ставки выше, чем на северном маршруте, зато намного стабильнее — и для многих клиентов предсказуемость стоит этой разницы.</p>',
                'uz' => '<p>Qozogʻiston, Kaspiy dengizi, Ozarbayjon va Gruziya orqali oʻtadigan yoʻnalish hozir gʻarbiy Xitoydan Yevropagacha 18–25 kun oladi, asosiy tor joy esa hamon Kaspiy orqali parom kechuvi. Yangi paromlar va Oqtov hamda Olat portlarining kengaytirilishi bu yil quvvat qoʻshmoqda.</p><p>Stavkalar shimoliy yoʻnalishdan yuqori, lekin ancha barqaror — koʻplab mijozlar uchun aniqlik bu farqga arziydi.</p>',
            ]),
            $post('how-to-prepare-your-cargo-for-international-transport', 'guides', 'advantage-coordination.jpg', '2026-01-08', [
                'en' => 'How to prepare your cargo for international transport',
                'ru' => 'Как подготовить груз к международной перевозке',
                'uz' => 'Yukni xalqaro tashishga qanday tayyorlash kerak',
            ], [
                'en' => 'Packaging, labelling and paperwork — a checklist for your first international shipment.',
                'ru' => 'Упаковка, маркировка и документы — чек-лист для вашей первой международной перевозки.',
                'uz' => 'Qadoqlash, markirovka va hujjatlar — birinchi xalqaro yukingiz uchun nazorat roʻyxati.',
            ], [
                'en' => '<p>Pack goods for the roughest part of the journey, not the smoothest: use pallets and stretch film, protect corners and keep the weight evenly spread. Label every place with the consignee, the number of the place and handling marks.</p><p>Prepare the invoice, packing list and contract in advance and check that weights and descriptions match. Your manager will tell you which certificates the destination country requires.</p>',
                'ru' => '<p>Упаковывайте груз в расчёте на самый тяжёлый участок пути, а не на самый лёгкий: используйте паллеты и стрейч-плёнку, защищайте углы и равномерно распределяйте вес. Маркируйте каждое место: получатель, номер места и манипуляционные знаки.</p><p>Заранее подготовьте инвойс, упаковочный лист и контракт и проверьте, что вес и описание совпадают. Менеджер подскажет, какие сертификаты требует страна назначения.</p>',
                'uz' => '<p>Yukni yoʻlning eng yengil emas, eng ogʻir qismiga moʻljallab qadoqlang: paletlar va streych-plyonkadan foydalaning, burchaklarni himoya qiling va ogʻirlikni teng taqsimlang. Har bir joyni markirovka qiling: qabul qiluvchi, joy raqami va ehtiyot belgilari.</p><p>Invoys, qadoqlash varaqasi va shartnomani oldindan tayyorlang hamda ogʻirlik va tavsif mos kelishini tekshiring. Menejer manzil davlati qaysi sertifikatlarni talab qilishini aytib beradi.</p>',
            ]),
        ];
    }
}
