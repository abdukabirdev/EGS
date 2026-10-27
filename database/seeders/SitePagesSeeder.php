<?php

namespace Database\Seeders;

use App\Enums\FeatureIcon;
use App\Enums\TransportMode;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Office;
use App\Models\ShippingRoute;
use App\Models\TeamMember;
use App\Models\Vacancy;
use Database\Seeders\Concerns\SeedsSiteContent;
use Illuminate\Database\Seeder;

/**
 * Fills the inner pages (about, solutions, team, vacancies, certificates, news, contacts, request a quote)
 * with the content from the approved design (EN) and its RU / UZ translations.
 *
 * Safe to run again, like {@see HomePageSeeder}: page texts only receive the keys they are missing,
 * and each list is seeded only while its table is still empty.
 */
class SitePagesSeeder extends Seeder
{
    use SeedsSiteContent;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings([
            'about_page' => $this->aboutPage(),
            'solutions_page' => $this->solutionsPage(),
            'solution_page' => $this->solutionPage(),
            'team_page' => $this->teamPage(),
            'vacancies_page' => $this->vacanciesPage(),
            'quote_page' => [
                'title' => ['en' => "Get a shipping quote\nfor your cargo", 'ru' => "Рассчитайте стоимость\nперевозки груза", 'uz' => "Yukingizni tashish\nnarxini hisoblang"],
                'intro' => [
                    'en' => 'Two short steps, about 2 minutes. A manager replies with a fixed price within 2 working hours.',
                    'ru' => 'Два коротких шага, около 2 минут. Менеджер ответит фиксированной ценой в течение 2 рабочих часов.',
                    'uz' => 'Ikki qisqa qadam, taxminan 2 daqiqa. Menejer 2 ish soati ichida qatʼiy narx bilan javob beradi.',
                ],
                'steps' => [
                    ['title' => ['en' => 'We review your request', 'ru' => 'Мы изучаем заявку', 'uz' => 'Soʻrovingizni koʻrib chiqamiz'], 'text' => [
                        'en' => 'A logistics manager checks the route, cargo and the best transport option.',
                        'ru' => 'Менеджер по логистике проверяет маршрут, груз и лучший вариант перевозки.',
                        'uz' => 'Logistika menejeri yoʻnalish, yuk va eng yaxshi tashish variantini tekshiradi.',
                    ]],
                    ['title' => ['en' => 'You get a fixed quote', 'ru' => 'Вы получаете фиксированную цену', 'uz' => 'Qatʼiy narxni olasiz'], 'text' => [
                        'en' => 'By phone or email within 2 working hours — no hidden fees.',
                        'ru' => 'По телефону или email в течение 2 рабочих часов — без скрытых платежей.',
                        'uz' => 'Telefon yoki email orqali 2 ish soati ichida — yashirin toʻlovlarsiz.',
                    ]],
                    ['title' => ['en' => 'We handle the rest', 'ru' => 'Остальное — на нас', 'uz' => 'Qolgani bizning zimmamizda'], 'text' => [
                        'en' => 'Pickup, documents, customs and tracking until delivery.',
                        'ru' => 'Забор груза, документы, таможня и отслеживание до доставки.',
                        'uz' => 'Yukni olish, hujjatlar, bojxona va yetkazilgunga qadar kuzatish.',
                    ]],
                ],
                'talk_note' => [
                    'en' => 'Mon–Sat, 09:00–18:00 · replies in Telegram within 15 min',
                    'ru' => 'Пн–Сб, 09:00–18:00 · в Telegram отвечаем за 15 минут',
                    'uz' => 'Du–Sh, 09:00–18:00 · Telegramda 15 daqiqada javob beramiz',
                ],
                'trust' => [
                    ['value' => '12+', 'label' => ['en' => 'years on the market', 'ru' => 'лет на рынке', 'uz' => 'yil bozorda']],
                    ['value' => '640+', 'label' => ['en' => 'clients served', 'ru' => 'клиентов', 'uz' => 'mijoz']],
                    ['value' => '9', 'label' => ['en' => 'offices', 'ru' => 'офисов', 'uz' => 'ofis']],
                ],
            ],
            'contacts_page' => [
                'title' => ['en' => 'Contacts', 'ru' => 'Контакты', 'uz' => 'Kontaktlar'],
                'intro' => [
                    'en' => 'Questions about a shipment or a new route? Reach us directly or leave a request — a manager will contact you within one business day.',
                    'ru' => 'Вопросы о перевозке или новом маршруте? Свяжитесь с нами напрямую или оставьте заявку — менеджер ответит в течение одного рабочего дня.',
                    'uz' => 'Yuk yoki yangi yoʻnalish boʻyicha savollar bormi? Biz bilan toʻgʻridan-toʻgʻri bogʻlaning yoki soʻrov qoldiring — menejer bir ish kuni ichida javob beradi.',
                ],
                'form_heading' => ['en' => 'Write to us', 'ru' => 'Напишите нам', 'uz' => 'Bizga yozing'],
                'form_text' => [
                    'en' => 'General questions, partnerships, media or feedback — we reply within one business day.',
                    'ru' => 'Общие вопросы, партнёрство, СМИ или отзывы — отвечаем в течение одного рабочего дня.',
                    'uz' => 'Umumiy savollar, hamkorlik, OAV yoki fikr-mulohazalar — bir ish kuni ichida javob beramiz.',
                ],
                'quote_heading' => ['en' => 'Need a price for a shipment?', 'ru' => 'Нужна стоимость перевозки?', 'uz' => 'Yuk tashish narxi kerakmi?'],
                'quote_text' => [
                    'en' => 'Use the quote form — you get a fixed price within 2 hours.',
                    'ru' => 'Заполните форму расчёта — фиксированная цена придёт в течение 2 часов.',
                    'uz' => 'Hisoblash formasidan foydalaning — qatʼiy narxni 2 soat ichida olasiz.',
                ],
                'offices_heading' => ['en' => "Nine offices.\nOne network.", 'ru' => "Девять офисов.\nОдна сеть.", 'uz' => "Toʻqqizta ofis.\nBitta tarmoq."],
                'offices_text' => [
                    'en' => 'Choose a city to see the office location, address and opening hours.',
                    'ru' => 'Выберите город, чтобы увидеть офис на карте, адрес и часы работы.',
                    'uz' => 'Ofis joylashuvi, manzili va ish vaqtini koʻrish uchun shaharni tanlang.',
                ],
            ],
            'certificates_page' => [
                'title' => ['en' => "Certificates &\nlicenses", 'ru' => "Сертификаты\nи лицензии", 'uz' => "Sertifikatlar\nva litsenziyalar"],
                'intro' => [
                    'en' => 'Licenses, memberships and official documents that confirm our standards. Click any certificate to view it full size.',
                    'ru' => 'Лицензии, членства и официальные документы, которые подтверждают наши стандарты. Нажмите на сертификат, чтобы открыть его целиком.',
                    'uz' => 'Standartlarimizni tasdiqlaydigan litsenziyalar, aʼzoliklar va rasmiy hujjatlar. Toʻliq koʻrish uchun istalgan sertifikatni bosing.',
                ],
            ],
        ]);

        $this->seedList(ShippingRoute::class, $this->ordered($this->shippingRoutes()), fn (ShippingRoute $route): string => ($route->origin['en'] ?? '').' → '.($route->destination['en'] ?? ''));

        $this->seedList(Faq::class, $this->ordered($this->faqs()), fn (Faq $faq): string => $faq->question['en'] ?? '');
        $this->seedList(Department::class, $this->ordered($this->departments()), fn (Department $department): string => $department->slug);
        $this->seedList(TeamMember::class, $this->teamMembers(), fn (TeamMember $member): string => $member->name);
        $this->seedList(Vacancy::class, $this->ordered($this->vacancies()), fn (Vacancy $vacancy): string => $vacancy->title['en'] ?? '');
        $this->seedList(Certificate::class, $this->ordered($this->certificates()), fn (Certificate $certificate): string => $certificate->title['en'] ?? '');
        $this->seedList(Office::class, $this->ordered($this->offices()), fn (Office $office): string => $office->city['en'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function aboutPage(): array
    {
        return [
            'title' => ['en' => 'About EGS Group', 'ru' => 'О компании EGS Group', 'uz' => 'EGS Group haqida'],
            'intro' => [
                'en' => 'Our story, experience, values and the people who lead EGS — twelve years of moving cargo across Asia, Europe and the Middle East.',
                'ru' => 'Наша история, опыт, ценности и люди, которые руководят EGS, — двенадцать лет перевозок по Азии, Европе и Ближнему Востоку.',
                'uz' => 'Tariximiz, tajribamiz, qadriyatlarimiz va EGSni boshqaradigan insonlar — Osiyo, Yevropa va Yaqin Sharq boʻylab oʻn ikki yillik yuk tashish.',
            ],
            'story_heading' => [
                'en' => 'Cargo across three continents, managed by one team.',
                'ru' => 'Грузы на трёх континентах под управлением одной команды.',
                'uz' => 'Uch qitʼadagi yuklar — bitta jamoa boshqaruvida.',
            ],
            'story_text' => [
                'en' => 'Since 2014 EGS Group has handled road, air, sea and rail freight for 640+ companies — with one manager responsible for your cargo from pickup to delivery.',
                'ru' => 'С 2014 года EGS Group организует авто-, авиа-, морские и железнодорожные перевозки для 640+ компаний — и за ваш груз от забора до доставки отвечает один менеджер.',
                'uz' => '2014 yildan beri EGS Group 640 dan ortiq kompaniya uchun avtomobil, havo, dengiz va temir yoʻl tashuvlarini tashkil qiladi — yukingiz uchun olishdan yetkazishgacha bitta menejer javob beradi.',
            ],
            'story_points' => [
                ['text' => ['en' => 'One dedicated manager for every shipment', 'ru' => 'Персональный менеджер для каждой перевозки', 'uz' => 'Har bir yuk uchun shaxsiy menejer']],
                ['text' => ['en' => 'Own offices in 9 cities and 200+ vetted carriers', 'ru' => 'Свои офисы в 9 городах и 200+ проверенных перевозчиков', 'uz' => '9 ta shaharda oʻz ofislarimiz va 200 dan ortiq tekshirilgan tashuvchi']],
                ['text' => ['en' => 'Real-time tracking in the client portal', 'ru' => 'Отслеживание в реальном времени в личном кабинете', 'uz' => 'Shaxsiy kabinetda real vaqtda kuzatish']],
            ],
            'video_url' => null,
            'video_poster' => $this->storeImage('quote-truck.jpg', 'site'),
            'video_caption' => ['en' => 'EGS Group · Corporate film', 'ru' => 'EGS Group · Корпоративный фильм', 'uz' => 'EGS Group · Korporativ film'],
            'video_title' => ['en' => 'Our story in two minutes', 'ru' => 'Наша история за две минуты', 'uz' => 'Tariximiz ikki daqiqada'],
            'video_duration' => '02:14',
            'numbers_heading' => ['en' => "Scale you can\nrely on.", 'ru' => "Масштаб, на который\nможно положиться.", 'uz' => "Ishonsa boʻladigan\nmiqyos."],
            'numbers_text' => [
                'en' => 'Figures we are proud of — and that our clients feel in every shipment.',
                'ru' => 'Цифры, которыми мы гордимся, — и которые клиенты ощущают в каждой перевозке.',
                'uz' => 'Biz faxrlanadigan raqamlar — mijozlarimiz ularni har bir yukda his qiladi.',
            ],
            'milestones_heading' => ['en' => "Milestones that\nshaped EGS.", 'ru' => "Вехи, которые\nсформировали EGS.", 'uz' => "EGSni shakllantirgan\nbosqichlar."],
            'milestones_text' => [
                'en' => 'From a single office in Tashkent to an international network — the key moments of our growth.',
                'ru' => 'От одного офиса в Ташкенте до международной сети — ключевые моменты нашего роста.',
                'uz' => 'Toshkentdagi bitta ofisdan xalqaro tarmoqqacha — oʻsishimizning asosiy lahzalari.',
            ],
            'milestones' => [
                [
                    'year' => '2014',
                    'title' => ['en' => 'Company founded', 'ru' => 'Основание компании', 'uz' => 'Kompaniya tashkil topdi'],
                    'text' => [
                        'en' => 'EGS Group opens its first office in Tashkent, focused on road freight across Central Asia.',
                        'ru' => 'EGS Group открывает первый офис в Ташкенте и занимается автоперевозками по Центральной Азии.',
                        'uz' => 'EGS Group Toshkentda birinchi ofisini ochadi va Markaziy Osiyo boʻylab avtomobil tashuviga eʼtibor qaratadi.',
                    ],
                ],
                [
                    'year' => '2017',
                    'title' => ['en' => 'First international lines', 'ru' => 'Первые международные линии', 'uz' => 'Birinchi xalqaro yoʻnalishlar'],
                    'text' => [
                        'en' => 'Regular routes to Europe and China, with customs brokerage brought in-house.',
                        'ru' => 'Регулярные маршруты в Европу и Китай, собственный таможенный брокер.',
                        'uz' => 'Yevropa va Xitoyga muntazam yoʻnalishlar, oʻzimizning bojxona brokerimiz.',
                    ],
                ],
                [
                    'year' => '2020',
                    'title' => ['en' => 'Office in Dubai', 'ru' => 'Офис в Дубае', 'uz' => 'Dubaydagi ofis'],
                    'text' => [
                        'en' => 'A Middle East hub opens, linking sea and air freight through Jebel Ali.',
                        'ru' => 'Открывается хаб на Ближнем Востоке, связывающий морские и авиаперевозки через Джебель-Али.',
                        'uz' => 'Yaqin Sharqda Jebel Ali orqali dengiz va havo tashuvlarini bogʻlovchi xab ochiladi.',
                    ],
                ],
                [
                    'year' => '2023',
                    'title' => ['en' => 'Own partner network', 'ru' => 'Собственная сеть партнёров', 'uz' => 'Oʻz hamkorlar tarmogʻimiz'],
                    'text' => [
                        'en' => 'More than 200 vetted carriers and agents across 40 countries.',
                        'ru' => 'Более 200 проверенных перевозчиков и агентов в 40 странах.',
                        'uz' => '40 ta davlatda 200 dan ortiq tekshirilgan tashuvchi va agentlar.',
                    ],
                ],
                [
                    'year' => '2026',
                    'title' => ['en' => '9 offices worldwide', 'ru' => '9 офисов по всему миру', 'uz' => 'Dunyo boʻylab 9 ta ofis'],
                    'text' => [
                        'en' => 'Multimodal logistics with real-time tracking in the client portal.',
                        'ru' => 'Мультимодальная логистика с отслеживанием в реальном времени в личном кабинете.',
                        'uz' => 'Shaxsiy kabinetda real vaqtda kuzatiladigan multimodal logistika.',
                    ],
                ],
            ],
            'mission_quote' => [
                'en' => 'To make international logistics simple, transparent and reliable —',
                'ru' => 'Сделать международную логистику простой, прозрачной и надёжной —',
                'uz' => 'Xalqaro logistikani oddiy, shaffof va ishonchli qilish —',
            ],
            'mission_quote_muted' => [
                'en' => 'so our clients can focus on growing their business while we take care of every kilometre in between.',
                'ru' => 'чтобы клиенты могли развивать свой бизнес, пока мы заботимся о каждом километре пути.',
                'uz' => 'mijozlarimiz biznesini rivojlantirishga eʼtibor qaratsin, yoʻlning har bir kilometrini esa biz oʻz zimmamizga olamiz.',
            ],
            'mission_author' => ['en' => 'Leadership team', 'ru' => 'Команда руководителей', 'uz' => 'Rahbariyat jamoasi'],
            'mission_author_note' => ['en' => 'EGS Group', 'ru' => 'EGS Group', 'uz' => 'EGS Group'],
            'values' => [
                [
                    'title' => ['en' => 'Reliability', 'ru' => 'Надёжность', 'uz' => 'Ishonchlilik'],
                    'text' => [
                        'en' => 'We commit only to what we can deliver — and deliver what we commit to.',
                        'ru' => 'Обещаем только то, что можем выполнить, — и выполняем обещанное.',
                        'uz' => 'Faqat bajara oladigan narsani vaʼda qilamiz — va vaʼdamizni bajaramiz.',
                    ],
                ],
                [
                    'title' => ['en' => 'Transparency', 'ru' => 'Прозрачность', 'uz' => 'Shaffoflik'],
                    'text' => [
                        'en' => 'Clear pricing, honest timelines and real-time status at every stage.',
                        'ru' => 'Понятные цены, честные сроки и статус в реальном времени на каждом этапе.',
                        'uz' => 'Tushunarli narxlar, halol muddatlar va har bir bosqichda real vaqtdagi holat.',
                    ],
                ],
                [
                    'title' => ['en' => 'Partnership', 'ru' => 'Партнёрство', 'uz' => 'Hamkorlik'],
                    'text' => [
                        'en' => 'We treat every client’s cargo as our own and build relationships for years.',
                        'ru' => 'Относимся к грузу каждого клиента как к своему и строим отношения на годы.',
                        'uz' => 'Har bir mijozning yukiga oʻzimiznikidek qaraymiz va yillarga choʻziladigan munosabatlar quramiz.',
                    ],
                ],
            ],
            'leadership_heading' => ['en' => "The people behind\nevery route.", 'ru' => "Люди, которые стоят\nза каждым маршрутом.", 'uz' => "Har bir yoʻnalish ortidagi\ninsonlar."],
            'leadership_text' => [
                'en' => 'Experienced leaders who have built EGS Group into a trusted international logistics partner.',
                'ru' => 'Опытные руководители, которые сделали EGS Group надёжным международным логистическим партнёром.',
                'uz' => 'EGS Groupni ishonchli xalqaro logistika hamkoriga aylantirgan tajribali rahbarlar.',
            ],
            'faq_heading' => ['en' => "Questions,\nanswered.", 'ru' => "Ответы\nна вопросы.", 'uz' => "Savollarga\njavoblar."],
            'faq_text' => [
                'en' => 'Can’t find what you’re looking for? Our team replies within one business day.',
                'ru' => 'Не нашли ответ? Наша команда отвечает в течение одного рабочего дня.',
                'uz' => 'Javob topa olmadingizmi? Jamoamiz bir ish kuni ichida javob beradi.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function solutionsPage(): array
    {
        $step = fn (array $title, array $text): array => ['title' => $title, 'text' => $text];

        return [
            'title' => ['en' => 'Solutions', 'ru' => 'Услуги', 'uz' => 'Xizmatlar'],
            'intro' => [
                'en' => 'Road, air, sea, rail and courier services — each one planned around your cargo, timeline and budget.',
                'ru' => 'Авто-, авиа-, морские, железнодорожные и курьерские перевозки — каждая под ваш груз, сроки и бюджет.',
                'uz' => 'Avtomobil, havo, dengiz, temir yoʻl va kuryerlik xizmatlari — har biri yukingiz, muddat va byudjetingizga moslab rejalashtiriladi.',
            ],
            'steps_heading' => ['en' => "From request to\ndelivery in 4 steps.", 'ru' => "От заявки до доставки\nза 4 шага.", 'uz' => "Soʻrovdan yetkazishgacha\n4 qadamda."],
            'steps_text' => [
                'en' => 'No paperwork on your side and no surprises on the invoice — we take care of the whole chain.',
                'ru' => 'Никакой бумажной работы с вашей стороны и никаких сюрпризов в счёте — всю цепочку берём на себя.',
                'uz' => 'Siz tomondan hech qanday qogʻozbozlik va hisobda kutilmagan narsalar yoʻq — butun zanjirni oʻzimiz boshqaramiz.',
            ],
            'steps' => [
                $step(['en' => 'Send a request', 'ru' => 'Оставьте заявку', 'uz' => 'Soʻrov yuboring'], [
                    'en' => 'Tell us the route, cargo and dates — via the form, phone or Telegram.',
                    'ru' => 'Расскажите о маршруте, грузе и сроках — через форму, по телефону или в Telegram.',
                    'uz' => 'Yoʻnalish, yuk va muddatlar haqida ayting — forma, telefon yoki Telegram orqali.',
                ]),
                $step(['en' => 'Get a fixed quote', 'ru' => 'Получите фиксированную цену', 'uz' => 'Qatʼiy narxni oling'], [
                    'en' => 'Within 2 hours you receive a price and the best transport option.',
                    'ru' => 'В течение 2 часов вы получите цену и лучший вариант перевозки.',
                    'uz' => '2 soat ichida narx va eng yaxshi tashish variantini olasiz.',
                ]),
                $step(['en' => 'We handle the rest', 'ru' => 'Остальное — на нас', 'uz' => 'Qolgani bizning zimmamizda'], [
                    'en' => 'Pickup, documents, customs and route monitoring by your manager.',
                    'ru' => 'Забор груза, документы, таможня и контроль маршрута — за вашим менеджером.',
                    'uz' => 'Yukni olish, hujjatlar, bojxona va yoʻnalish nazorati — menejeringiz zimmasida.',
                ]),
                $step(['en' => 'Track to delivery', 'ru' => 'Следите до доставки', 'uz' => 'Yetkazilguncha kuzating'], [
                    'en' => 'Follow your cargo in the client portal until it reaches the door.',
                    'ru' => 'Следите за грузом в личном кабинете, пока он не доберётся до двери.',
                    'uz' => 'Yuk eshigingizgacha yetib kelguncha uni shaxsiy kabinetda kuzating.',
                ]),
            ],
            'routes_heading' => ['en' => "Routes we run\nevery week.", 'ru' => "Маршруты, по которым\nмы ездим каждую неделю.", 'uz' => "Har hafta qatnaydigan\nyoʻnalishlarimiz."],
            'routes_text' => [
                'en' => 'Regular departures on our main corridors. Need something else? We build custom routes too.',
                'ru' => 'Регулярные отправки по основным коридорам. Нужно что-то другое? Построим индивидуальный маршрут.',
                'uz' => 'Asosiy yoʻlaklarimizda muntazam joʻnatmalar. Boshqa yoʻnalish kerakmi? Alohida yoʻnalish ham tuzamiz.',
            ],
        ];
    }

    /**
     * Texts shared by the pages of the individual services.
     *
     * @return array<string, mixed>
     */
    protected function solutionPage(): array
    {
        $point = fn (array $text): array => ['text' => $text];

        return [
            'other_heading' => ['en' => "Explore more\nways to ship.", 'ru' => "Другие способы\nдоставки.", 'uz' => "Yetkazishning\nboshqa usullari."],
            'quote_text' => [
                'en' => 'Leave your route and cargo details — your manager will call back with a fixed price and the best option.',
                'ru' => 'Оставьте маршрут и данные о грузе — менеджер перезвонит с фиксированной ценой и лучшим вариантом.',
                'uz' => 'Yoʻnalish va yuk haqidagi maʼlumotlarni qoldiring — menejer qatʼiy narx va eng yaxshi variant bilan qayta qoʻngʻiroq qiladi.',
            ],
            'quote_points' => [
                $point(['en' => 'Fixed price, no hidden fees', 'ru' => 'Фиксированная цена без скрытых платежей', 'uz' => 'Yashirin toʻlovlarsiz qatʼiy narx']),
                $point(['en' => 'Free consultation on documents', 'ru' => 'Бесплатная консультация по документам', 'uz' => 'Hujjatlar boʻyicha bepul maslahat']),
                $point(['en' => 'Reply within 2 working hours', 'ru' => 'Ответ в течение 2 рабочих часов', 'uz' => '2 ish soati ichida javob']),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function teamPage(): array
    {
        return [
            'title' => ['en' => 'Our team', 'ru' => 'Наша команда', 'uz' => 'Jamoamiz'],
            'intro' => [
                'en' => 'The culture, people and departments behind every EGS shipment — 120+ specialists across nine offices.',
                'ru' => 'Культура, люди и отделы, которые стоят за каждой перевозкой EGS, — 120+ специалистов в девяти офисах.',
                'uz' => 'Har bir EGS yuki ortidagi madaniyat, insonlar va boʻlimlar — toʻqqizta ofisda 120 dan ortiq mutaxassis.',
            ],
            'life_heading' => ['en' => 'Life at EGS.', 'ru' => 'Жизнь в EGS.', 'uz' => 'EGSdagi hayot.'],
            'life_text' => [
                'en' => 'Workshops, team trips, late nights before peak season — and a lot of shared wins along the way.',
                'ru' => 'Воркшопы, командные поездки, поздние вечера перед высоким сезоном — и много общих побед.',
                'uz' => 'Seminarlar, jamoaviy sayohatlar, mavsum oldidan kech tunlar — va koʻplab umumiy gʻalabalar.',
            ],
            'life_photos' => [
                $this->storeImage('about-team.jpg', 'team-life'),
                $this->storeImage('advantage-partners.jpg', 'team-life'),
                $this->storeImage('advantage-coordination.jpg', 'team-life'),
                $this->storeImage('advantage-experience.jpg', 'team-life'),
                $this->storeImage('testimonial-alex-morgan.jpg', 'team-life'),
                $this->storeImage('quote-truck.jpg', 'team-life'),
            ],
            'people_heading' => ['en' => "People who move\nyour cargo.", 'ru' => "Люди, которые\nвезут ваш груз.", 'uz' => "Yukingizni yetkazadigan\ninsonlar."],
            'join_heading' => ['en' => "Want to join\nEGS Group?", 'ru' => "Хотите в команду\nEGS Group?", 'uz' => "EGS Group jamoasiga\nqoʻshilmoqchimisiz?"],
            'join_text' => [
                'en' => 'We are growing and always open to people who love logistics, clear processes and solving real problems for clients.',
                'ru' => 'Мы растём и всегда рады людям, которые любят логистику, понятные процессы и решение реальных задач клиентов.',
                'uz' => 'Biz oʻsib bormoqdamiz va logistikani, aniq jarayonlarni hamda mijozlarning real muammolarini hal qilishni yaxshi koʻradigan insonlarga doim ochiqmiz.',
            ],
            'join_image' => $this->storeImage('advantage-experience.jpg', 'site'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function vacanciesPage(): array
    {
        $perk = fn (FeatureIcon $icon, array $title, array $text): array => ['icon' => $icon->value, 'title' => $title, 'text' => $text];

        return [
            'title' => ['en' => 'Vacancies', 'ru' => 'Вакансии', 'uz' => 'Boʻsh ish oʻrinlari'],
            'intro' => [
                'en' => 'Open positions at EGS Group. Applications go through hh.uz — the link opens in a new tab.',
                'ru' => 'Открытые вакансии EGS Group. Отклики принимаем через hh.uz — ссылка откроется в новой вкладке.',
                'uz' => 'EGS Groupdagi boʻsh ish oʻrinlari. Arizalar hh.uz orqali qabul qilinadi — havola yangi oynada ochiladi.',
            ],
            'perks_heading' => ['en' => "Grow with an\ninternational team.", 'ru' => "Растите вместе\nс международной командой.", 'uz' => "Xalqaro jamoa bilan\nbirga oʻsing."],
            'perks_text' => [
                'en' => 'We invest in people: clear roles, real responsibility and room to move between offices and departments.',
                'ru' => 'Мы вкладываемся в людей: понятные роли, реальная ответственность и возможность переходить между офисами и отделами.',
                'uz' => 'Biz insonlarga sarmoya kiritamiz: aniq vazifalar, haqiqiy masʼuliyat va ofislar hamda boʻlimlar oʻrtasida oʻtish imkoniyati.',
            ],
            'perks' => [
                $perk(FeatureIcon::TrendingUp, ['en' => 'Career growth', 'ru' => 'Карьерный рост', 'uz' => 'Karyera oʻsishi'], [
                    'en' => 'Mentoring, internal training and promotions based on results.',
                    'ru' => 'Наставничество, внутреннее обучение и повышение по результатам.',
                    'uz' => 'Murabbiylik, ichki oʻqitish va natijalarga koʻra lavozim oshishi.',
                ]),
                $perk(FeatureIcon::Globe, ['en' => 'International exposure', 'ru' => 'Международный опыт', 'uz' => 'Xalqaro tajriba'], [
                    'en' => 'Work with partners in 40+ countries and offices in 9 cities.',
                    'ru' => 'Работа с партнёрами в 40+ странах и офисами в 9 городах.',
                    'uz' => '40 dan ortiq davlatdagi hamkorlar va 9 ta shahardagi ofislar bilan ishlash.',
                ]),
                $perk(FeatureIcon::ShieldCheck, ['en' => 'Official employment', 'ru' => 'Официальное трудоустройство', 'uz' => 'Rasmiy ishga joylashish'], [
                    'en' => 'Full social package, stable salary and bonuses for results.',
                    'ru' => 'Полный соцпакет, стабильная зарплата и бонусы за результат.',
                    'uz' => 'Toʻliq ijtimoiy paket, barqaror maosh va natija uchun bonuslar.',
                ]),
                $perk(FeatureIcon::Users, ['en' => 'Strong team culture', 'ru' => 'Сильная командная культура', 'uz' => 'Kuchli jamoaviy madaniyat'], [
                    'en' => 'Team trips, holidays together and a modern office in Tashkent.',
                    'ru' => 'Командные поездки, общие праздники и современный офис в Ташкенте.',
                    'uz' => 'Jamoaviy sayohatlar, birgalikdagi bayramlar va Toshkentdagi zamonaviy ofis.',
                ]),
            ],
            'empty_heading' => ['en' => 'No open positions right now', 'ru' => 'Сейчас открытых вакансий нет', 'uz' => 'Hozircha boʻsh ish oʻrinlari yoʻq'],
            'empty_text' => [
                'en' => 'Send us your CV anyway — we will get in touch as soon as a suitable position opens up.',
                'ru' => 'Всё равно пришлите резюме — мы свяжемся с вами, как только появится подходящая вакансия.',
                'uz' => 'Baribir rezyumengizni yuboring — mos lavozim ochilishi bilan siz bilan bogʻlanamiz.',
            ],
            'cv_url' => 'https://hh.uz/',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function vacancies(): array
    {
        $departments = Department::query()->pluck('id', 'slug');
        $tashkent = ['en' => 'Tashkent', 'ru' => 'Ташкент', 'uz' => 'Toshkent'];
        $fullTime = ['en' => 'Full-time', 'ru' => 'Полная занятость', 'uz' => 'Toʻliq stavka'];
        $vacancy = fn (string $department, array $title, array $description, ?array $location = null): array => [
            'department_id' => $departments[$department] ?? null,
            'title' => $title,
            'description' => $description,
            'location' => $location ?? $tashkent,
            'employment_type' => $fullTime,
            'apply_url' => 'https://hh.uz/',
        ];

        return [
            $vacancy('sales', ['en' => 'Sales Manager', 'ru' => 'Менеджер по продажам', 'uz' => 'Savdo menejeri'], [
                'en' => 'Find and grow B2B clients, prepare commercial offers and manage deals from first call to first shipment.',
                'ru' => 'Находить и развивать B2B-клиентов, готовить коммерческие предложения и вести сделки от первого звонка до первой перевозки.',
                'uz' => 'B2B mijozlarni topish va rivojlantirish, tijorat takliflarini tayyorlash hamda bitimlarni birinchi qoʻngʻiroqdan birinchi yukgacha olib borish.',
            ]),
            $vacancy('logistics', ['en' => 'International Logistics Specialist', 'ru' => 'Специалист по международной логистике', 'uz' => 'Xalqaro logistika mutaxassisi'], [
                'en' => 'Plan multimodal routes, coordinate carriers and keep clients updated at every stage of delivery.',
                'ru' => 'Планировать мультимодальные маршруты, координировать перевозчиков и держать клиентов в курсе на каждом этапе доставки.',
                'uz' => 'Multimodal yoʻnalishlarni rejalashtirish, tashuvchilarni muvofiqlashtirish va mijozlarni yetkazishning har bir bosqichidan xabardor qilish.',
            ]),
            $vacancy('it', ['en' => 'Frontend Developer', 'ru' => 'Frontend-разработчик', 'uz' => 'Frontend dasturchi'], [
                'en' => 'Build and improve our website and client portal with React and TypeScript, together with design and backend.',
                'ru' => 'Разрабатывать и улучшать сайт и личный кабинет на React и TypeScript вместе с дизайнерами и бэкендом.',
                'uz' => 'Dizayn va backend jamoasi bilan birga React va TypeScript’da saytimiz va shaxsiy kabinetni yaratish hamda yaxshilash.',
            ], ['en' => 'Tashkent / Hybrid', 'ru' => 'Ташкент / гибрид', 'uz' => 'Toshkent / gibrid']),
            $vacancy('operations', ['en' => 'Documentation Specialist', 'ru' => 'Специалист по документации', 'uz' => 'Hujjatlar boʻyicha mutaxassis'], [
                'en' => 'Prepare CMR, TIR, invoices and customs documents and make sure every shipment crosses borders smoothly.',
                'ru' => 'Готовить CMR, TIR, инвойсы и таможенные документы и следить, чтобы каждый груз проходил границы без задержек.',
                'uz' => 'CMR, TIR, invoyslar va bojxona hujjatlarini tayyorlash hamda har bir yuk chegaradan muammosiz oʻtishini taʼminlash.',
            ]),
            $vacancy('finance', ['en' => 'Financial Analyst', 'ru' => 'Финансовый аналитик', 'uz' => 'Moliyaviy tahlilchi'], [
                'en' => 'Build reports and forecasts, analyse route profitability and support budgeting across offices.',
                'ru' => 'Готовить отчёты и прогнозы, анализировать доходность маршрутов и помогать с бюджетированием офисов.',
                'uz' => 'Hisobot va prognozlar tuzish, yoʻnalishlar rentabelligini tahlil qilish va ofislar byudjetini rejalashtirishda yordam berish.',
            ]),
        ];
    }

    /**
     * The certificates with placeholder scans drawn like in the design; the real scans are uploaded in the admin panel.
     *
     * @return list<array<string, mixed>>
     */
    protected function certificates(): array
    {
        $certificate = fn (string $image, array $title, array $description, string $issuer): array => [
            'title' => $title,
            'description' => $description,
            'issuer' => $issuer,
            'image' => $this->storeImage("certificate-{$image}.svg", 'certificates'),
        ];
        $qualityManagement = ['en' => 'Quality management system', 'ru' => 'Система менеджмента качества', 'uz' => 'Sifat menejmenti tizimi'];

        return [
            $certificate('iso-9001', ['en' => 'ISO 9001:2015', 'ru' => 'ISO 9001:2015', 'uz' => 'ISO 9001:2015'], $qualityManagement, 'Bureau Veritas'),
            $certificate('fiata', ['en' => 'FIATA Membership', 'ru' => 'Членство в FIATA', 'uz' => 'FIATA aʼzoligi'], [
                'en' => 'International Federation of Freight Forwarders',
                'ru' => 'Международная федерация экспедиторских ассоциаций',
                'uz' => 'Xalqaro ekspeditorlik assotsiatsiyalari federatsiyasi',
            ], 'FIATA'),
            $certificate('iata-cargo-agent', ['en' => 'IATA Cargo Agent', 'ru' => 'Грузовой агент IATA', 'uz' => 'IATA yuk agenti'], [
                'en' => 'Accredited air cargo agent',
                'ru' => 'Аккредитованный агент по авиагрузам',
                'uz' => 'Akkreditatsiyadan oʻtgan aviayuk agenti',
            ], 'IATA'),
            $certificate('customs-broker', ['en' => 'Customs Broker License', 'ru' => 'Лицензия таможенного брокера', 'uz' => 'Bojxona brokeri litsenziyasi'], [
                'en' => 'Customs representation in Uzbekistan',
                'ru' => 'Таможенное представительство в Узбекистане',
                'uz' => 'Oʻzbekistonda bojxona vakilligi',
            ], 'State Customs Committee'),
            $certificate('tir-carnet', ['en' => 'TIR Carnet Holder', 'ru' => 'Держатель книжек МДП', 'uz' => 'TIR kitobchasi egasi'], [
                'en' => 'International road transport under TIR',
                'ru' => 'Международные автоперевозки по системе МДП',
                'uz' => 'TIR tizimi boʻyicha xalqaro avtotashuvlar',
            ], 'IRU'),
            $certificate('aircuz', ['en' => 'AIRCUZ Member', 'ru' => 'Член АМАП Узбекистана', 'uz' => 'AIRCUZ aʼzosi'], [
                'en' => 'Association of International Road Carriers',
                'ru' => 'Ассоциация международных автоперевозчиков',
                'uz' => 'Xalqaro avtotashuvchilar uyushmasi',
            ], 'AIRCUZ'),
            $certificate('iso-14001', ['en' => 'ISO 14001:2015', 'ru' => 'ISO 14001:2015', 'uz' => 'ISO 14001:2015'], [
                'en' => 'Environmental management system',
                'ru' => 'Система экологического менеджмента',
                'uz' => 'Ekologik menejment tizimi',
            ], 'Bureau Veritas'),
            $certificate('dangerous-goods', ['en' => 'Dangerous Goods (DGR)', 'ru' => 'Опасные грузы (DGR)', 'uz' => 'Xavfli yuklar (DGR)'], [
                'en' => 'Certified handling of hazardous cargo',
                'ru' => 'Сертифицированная работа с опасными грузами',
                'uz' => 'Xavfli yuklar bilan sertifikatlangan ishlash',
            ], 'IATA'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function offices(): array
    {
        $weekdays = ['en' => 'Mon–Fri, 09:00–18:00', 'ru' => 'Пн–Пт, 09:00–18:00', 'uz' => 'Du–Ju, 09:00–18:00'];
        $office = fn (array $city, array $address, string $phone, string $email, float $latitude, float $longitude, ?array $hours = null, bool $head = false): array => [
            'city' => $city,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'working_hours' => $hours ?? $weekdays,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'is_head_office' => $head,
        ];

        return [
            $office(['en' => 'Tashkent', 'ru' => 'Ташкент', 'uz' => 'Toshkent'], [
                'en' => 'Amir Temur Ave. 107B, office 12, Tashkent, Uzbekistan',
                'ru' => 'пр. Амира Темура, 107Б, офис 12, Ташкент, Узбекистан',
                'uz' => 'Amir Temur shoh koʻchasi, 107B, 12-ofis, Toshkent, Oʻzbekiston',
            ], '+998 71 200 00 00', 'tashkent@egsgroup.uz', 41.3388, 69.2848, ['en' => 'Mon–Sat, 09:00–18:00', 'ru' => 'Пн–Сб, 09:00–18:00', 'uz' => 'Du–Sh, 09:00–18:00'], true),
            $office(['en' => 'Dubai', 'ru' => 'Дубай', 'uz' => 'Dubay'], [
                'en' => 'Office 1504, Bay Square 7, Business Bay, Dubai, UAE',
                'ru' => 'Офис 1504, Bay Square 7, Business Bay, Дубай, ОАЭ',
                'uz' => '1504-ofis, Bay Square 7, Business Bay, Dubay, BAA',
            ], '+971 4 000 0000', 'dubai@egsgroup.uz', 25.1857, 55.2797),
            $office(['en' => 'Istanbul', 'ru' => 'Стамбул', 'uz' => 'Istanbul'], [
                'en' => 'Büyükdere Cad. 185, Levent, 34394 Istanbul, Türkiye',
                'ru' => 'Büyükdere Cad. 185, Левент, 34394 Стамбул, Турция',
                'uz' => 'Büyükdere Cad. 185, Levent, 34394 Istanbul, Turkiya',
            ], '+90 212 000 00 00', 'istanbul@egsgroup.uz', 41.0797, 29.0115),
            $office(['en' => 'Guangzhou', 'ru' => 'Гуанчжоу', 'uz' => 'Guanchjou'], [
                'en' => 'Room 2108, Tianhe Rd. 208, Tianhe District, Guangzhou, China',
                'ru' => 'Офис 2108, Tianhe Rd. 208, район Тяньхэ, Гуанчжоу, Китай',
                'uz' => '2108-xona, Tianhe Rd. 208, Tyanxe tumani, Guanchjou, Xitoy',
            ], '+86 20 0000 0000', 'guangzhou@egsgroup.uz', 23.1367, 113.3245),
            $office(['en' => 'Almaty', 'ru' => 'Алматы', 'uz' => 'Olmaota'], [
                'en' => 'Al-Farabi Ave. 77/7, Almaty, Kazakhstan',
                'ru' => 'пр. Аль-Фараби, 77/7, Алматы, Казахстан',
                'uz' => 'Al-Forobiy shoh koʻchasi, 77/7, Olmaota, Qozogʻiston',
            ], '+7 727 000 00 00', 'almaty@egsgroup.uz', 43.2185, 76.9275),
            $office(['en' => 'Moscow', 'ru' => 'Москва', 'uz' => 'Moskva'], [
                'en' => 'Presnenskaya Emb. 12, Moscow, Russia',
                'ru' => 'Пресненская наб., 12, Москва, Россия',
                'uz' => 'Presnenskaya sohil koʻchasi, 12, Moskva, Rossiya',
            ], '+7 495 000 00 00', 'moscow@egsgroup.uz', 55.7494, 37.5395),
            $office(['en' => 'Shanghai', 'ru' => 'Шанхай', 'uz' => 'Shanxay'], [
                'en' => 'Lujiazui Ring Rd. 1000, Pudong, Shanghai, China',
                'ru' => 'Lujiazui Ring Rd. 1000, Пудун, Шанхай, Китай',
                'uz' => 'Lujiazui Ring Rd. 1000, Pudun, Shanxay, Xitoy',
            ], '+86 21 0000 0000', 'shanghai@egsgroup.uz', 31.2397, 121.4998),
            $office(['en' => 'Baku', 'ru' => 'Баку', 'uz' => 'Boku'], [
                'en' => 'Neftchilar Ave. 153, Baku, Azerbaijan',
                'ru' => 'пр. Нефтчиляр, 153, Баку, Азербайджан',
                'uz' => 'Neftchilar shoh koʻchasi, 153, Boku, Ozarbayjon',
            ], '+994 12 000 00 00', 'baku@egsgroup.uz', 40.3725, 49.8533),
            $office(['en' => 'Bishkek', 'ru' => 'Бишкек', 'uz' => 'Bishkek'], [
                'en' => 'Chuy Ave. 155, Bishkek, Kyrgyzstan',
                'ru' => 'пр. Чуй, 155, Бишкек, Кыргызстан',
                'uz' => 'Chuy shoh koʻchasi, 155, Bishkek, Qirgʻiziston',
            ], '+996 312 000 000', 'bishkek@egsgroup.uz', 42.8746, 74.6122),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function shippingRoutes(): array
    {
        $uzbekistan = ['en' => 'Uzbekistan', 'ru' => 'Узбекистан', 'uz' => 'Oʻzbekiston'];

        return [
            ['origin' => ['en' => 'China', 'ru' => 'Китай', 'uz' => 'Xitoy'], 'destination' => $uzbekistan, 'transport_modes' => [TransportMode::Road, TransportMode::Rail, TransportMode::Air], 'transit_time' => ['en' => '7–14 days', 'ru' => '7–14 дней', 'uz' => '7–14 kun']],
            ['origin' => ['en' => 'Turkey', 'ru' => 'Турция', 'uz' => 'Turkiya'], 'destination' => $uzbekistan, 'transport_modes' => [TransportMode::Road, TransportMode::Ocean], 'transit_time' => ['en' => '8–12 days', 'ru' => '8–12 дней', 'uz' => '8–12 kun']],
            ['origin' => ['en' => 'Europe', 'ru' => 'Европа', 'uz' => 'Yevropa'], 'destination' => ['en' => 'Central Asia', 'ru' => 'Центральная Азия', 'uz' => 'Markaziy Osiyo'], 'transport_modes' => [TransportMode::Road, TransportMode::Rail], 'transit_time' => ['en' => '10–16 days', 'ru' => '10–16 дней', 'uz' => '10–16 kun']],
            ['origin' => ['en' => 'UAE', 'ru' => 'ОАЭ', 'uz' => 'BAA'], 'destination' => $uzbekistan, 'transport_modes' => [TransportMode::Air, TransportMode::Ocean, TransportMode::Road], 'transit_time' => ['en' => '3–18 days', 'ru' => '3–18 дней', 'uz' => '3–18 kun']],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function faqs(): array
    {
        $faqs = [
            [
                ['en' => 'How do I calculate the cost of shipping?', 'ru' => 'Как рассчитать стоимость перевозки?', 'uz' => 'Tashish narxini qanday hisoblash mumkin?'],
                [
                    'en' => 'Send us the route, cargo type, weight and dimensions through the quote form or call your manager. We compare carriers and transport modes and come back with a detailed estimate — usually within a few hours on business days.',
                    'ru' => 'Отправьте маршрут, тип груза, вес и габариты через форму расчёта или позвоните менеджеру. Мы сравним перевозчиков и виды транспорта и пришлём подробный расчёт — обычно в течение нескольких часов в рабочие дни.',
                    'uz' => 'Yoʻnalish, yuk turi, ogʻirligi va oʻlchamlarini hisoblash formasi orqali yuboring yoki menejerga qoʻngʻiroq qiling. Biz tashuvchilar va transport turlarini solishtirib, batafsil hisob-kitobni yuboramiz — odatda ish kunlarida bir necha soat ichida.',
                ],
            ],
            [
                ['en' => 'Which countries and routes does EGS Group serve?', 'ru' => 'В какие страны и по каким маршрутам работает EGS Group?', 'uz' => 'EGS Group qaysi davlatlar va yoʻnalishlarda ishlaydi?'],
                [
                    'en' => 'We cover Central Asia, the CIS, China, Turkey, the Middle East and Europe, with our own offices in 9 cities and partners in 40+ countries. Regular lines run between China, Turkey, the UAE, Europe and Uzbekistan; other routes are planned on request.',
                    'ru' => 'Мы работаем в Центральной Азии, СНГ, Китае, Турции, на Ближнем Востоке и в Европе: свои офисы в 9 городах и партнёры в 40+ странах. Регулярные линии связывают Китай, Турцию, ОАЭ и Европу с Узбекистаном, другие маршруты строим по запросу.',
                    'uz' => 'Markaziy Osiyo, MDH, Xitoy, Turkiya, Yaqin Sharq va Yevropada ishlaymiz: 9 ta shaharda oʻz ofislarimiz va 40 dan ortiq davlatda hamkorlarimiz bor. Muntazam yoʻnalishlar Xitoy, Turkiya, BAA va Yevropani Oʻzbekiston bilan bogʻlaydi, boshqa yoʻnalishlarni soʻrov boʻyicha quramiz.',
                ],
            ],
            [
                ['en' => 'How can I track the status of my cargo?', 'ru' => 'Как отслеживать статус груза?', 'uz' => 'Yukim holatini qanday kuzatish mumkin?'],
                [
                    'en' => 'Every shipment gets a page in the client portal with its GPS position, milestones and documents. Your manager also notifies you at each border crossing and before delivery.',
                    'ru' => 'У каждой перевозки есть страница в личном кабинете с GPS-позицией, этапами и документами. Менеджер также сообщает вам о каждом пересечении границы и перед доставкой.',
                    'uz' => 'Har bir yuk uchun shaxsiy kabinetda GPS joylashuvi, bosqichlar va hujjatlar koʻrsatilgan sahifa bor. Menejer ham har bir chegaradan oʻtishda va yetkazishdan oldin sizni xabardor qiladi.',
                ],
            ],
            [
                ['en' => 'What documents are needed for international shipping?', 'ru' => 'Какие документы нужны для международной перевозки?', 'uz' => 'Xalqaro tashish uchun qanday hujjatlar kerak?'],
                [
                    'en' => 'Usually a commercial invoice, a packing list and a contract with the buyer; depending on the cargo, also certificates of origin or conformity. We prepare the CMR, TIR and customs declarations ourselves and tell you exactly what is missing.',
                    'ru' => 'Обычно это инвойс, упаковочный лист и контракт с покупателем, а в зависимости от груза — сертификаты происхождения или соответствия. CMR, TIR и таможенные декларации мы готовим сами и точно скажем, чего не хватает.',
                    'uz' => 'Odatda invoys, qadoqlash varaqasi va xaridor bilan shartnoma, yuk turiga qarab esa kelib chiqish yoki muvofiqlik sertifikatlari kerak boʻladi. CMR, TIR va bojxona deklaratsiyalarini oʻzimiz tayyorlaymiz va nima yetishmayotganini aniq aytamiz.',
                ],
            ],
            [
                ['en' => 'Do you handle customs clearance?', 'ru' => 'Вы занимаетесь таможенным оформлением?', 'uz' => 'Bojxona rasmiylashtiruvini bajarasizmi?'],
                [
                    'en' => 'Yes. Our licensed customs brokers clear cargo at export, transit and import, calculate duties in advance and keep you informed about every step.',
                    'ru' => 'Да. Наши лицензированные таможенные брокеры оформляют грузы при экспорте, транзите и импорте, заранее рассчитывают пошлины и держат вас в курсе каждого шага.',
                    'uz' => 'Ha. Litsenziyaga ega bojxona brokerlarimiz yuklarni eksport, tranzit va importda rasmiylashtiradi, bojlarni oldindan hisoblaydi va har bir qadamdan xabardor qiladi.',
                ],
            ],
            [
                ['en' => 'Can my cargo be insured?', 'ru' => 'Можно ли застраховать груз?', 'uz' => 'Yukni sugʻurta qilish mumkinmi?'],
                [
                    'en' => 'Yes. We arrange cargo insurance with partner insurers for the full value of the goods and the whole route, door to door. The cost is included in your quote on request.',
                    'ru' => 'Да. Мы оформляем страхование груза у партнёров-страховщиков на полную стоимость товара и весь маршрут «от двери до двери». По запросу стоимость включается в расчёт.',
                    'uz' => 'Ha. Hamkor sugʻurta kompaniyalari orqali yukni tovarning toʻliq qiymatiga va butun yoʻnalishga — eshikdan eshikkacha sugʻurta qilamiz. Soʻrov boʻyicha narxi hisob-kitobga kiritiladi.',
                ],
            ],
        ];

        return array_values(array_map(fn (array $faq): array => ['question' => $faq[0], 'answer' => $faq[1]], $faqs));
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function departments(): array
    {
        $departments = [
            'leadership' => ['en' => 'Leadership', 'ru' => 'Руководство', 'uz' => 'Rahbariyat'],
            'it' => ['en' => 'IT', 'ru' => 'IT', 'uz' => 'IT'],
            'finance' => ['en' => 'Finance', 'ru' => 'Финансы', 'uz' => 'Moliya'],
            'sales' => ['en' => 'Sales', 'ru' => 'Продажи', 'uz' => 'Savdo'],
            'logistics' => ['en' => 'Logistics', 'ru' => 'Логистика', 'uz' => 'Logistika'],
            'operations' => ['en' => 'Operations', 'ru' => 'Операции', 'uz' => 'Operatsiyalar'],
        ];

        return array_values(collect($departments)->map(fn (array $name, string $slug): array => ['slug' => $slug, 'name' => $name])->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function teamMembers(): array
    {
        $departments = Department::query()->pluck('id', 'slug');

        $members = [
            'leadership' => [
                ['Rustam Karimov', ['en' => 'Founder & CEO', 'ru' => 'Основатель и генеральный директор', 'uz' => 'Asoschi va bosh direktor'], 'leader-rustam.jpg'],
                ['Elena Sokolova', ['en' => 'Chief Operating Officer', 'ru' => 'Операционный директор', 'uz' => 'Operatsion direktor'], 'leader-elena.jpg'],
                ['Timur Abdullaev', ['en' => 'Head of International Freight', 'ru' => 'Руководитель международных перевозок', 'uz' => 'Xalqaro tashuvlar boʻlimi rahbari'], 'leader-timur.jpg'],
                ['Daniel Hughes', ['en' => 'Managing Director, Dubai', 'ru' => 'Управляющий директор, Дубай', 'uz' => 'Boshqaruvchi direktor, Dubay'], 'leader-daniel.jpg'],
            ],
            'it' => [
                ['Aziz Rakhimov', ['en' => 'Head of IT', 'ru' => 'Руководитель IT', 'uz' => 'IT boʻlimi rahbari']],
                ['Kamila Yusupova', ['en' => 'Frontend Developer', 'ru' => 'Frontend-разработчик', 'uz' => 'Frontend dasturchi']],
                ['Sergey Lim', ['en' => 'Backend Developer', 'ru' => 'Backend-разработчик', 'uz' => 'Backend dasturchi']],
                ['Nodira Tursunova', ['en' => 'QA Engineer', 'ru' => 'QA-инженер', 'uz' => 'QA muhandisi']],
            ],
            'finance' => [
                ['Dilnoza Azimova', ['en' => 'Chief Financial Officer', 'ru' => 'Финансовый директор', 'uz' => 'Moliya direktori']],
                ['Bekzod Nazarov', ['en' => 'Chief Accountant', 'ru' => 'Главный бухгалтер', 'uz' => 'Bosh buxgalter']],
                ['Malika Ergasheva', ['en' => 'Financial Analyst', 'ru' => 'Финансовый аналитик', 'uz' => 'Moliyaviy tahlilchi']],
                ['Oleg Kim', ['en' => 'Accountant', 'ru' => 'Бухгалтер', 'uz' => 'Buxgalter']],
            ],
            'sales' => [
                ['Jasur Mirzaev', ['en' => 'Head of Sales', 'ru' => 'Руководитель отдела продаж', 'uz' => 'Savdo boʻlimi rahbari']],
                ['Anna Petrova', ['en' => 'Key Account Manager', 'ru' => 'Менеджер по ключевым клиентам', 'uz' => 'Asosiy mijozlar menejeri']],
                ['Sherzod Usmonov', ['en' => 'Sales Manager', 'ru' => 'Менеджер по продажам', 'uz' => 'Savdo menejeri']],
                ['Laylo Karimova', ['en' => 'Sales Manager', 'ru' => 'Менеджер по продажам', 'uz' => 'Savdo menejeri']],
            ],
            'logistics' => [
                ['Farrukh Aliev', ['en' => 'Head of Logistics', 'ru' => 'Руководитель логистики', 'uz' => 'Logistika boʻlimi rahbari']],
                ['Ivan Morozov', ['en' => 'Road Freight Lead', 'ru' => 'Руководитель автоперевозок', 'uz' => 'Avtotashuvlar boʻyicha yetakchi']],
                ['Gulnora Saidova', ['en' => 'Sea & Air Coordinator', 'ru' => 'Координатор морских и авиаперевозок', 'uz' => 'Dengiz va havo tashuvlari koordinatori']],
                ['Akmal Hasanov', ['en' => 'Logistics Specialist', 'ru' => 'Специалист по логистике', 'uz' => 'Logistika mutaxassisi']],
            ],
            'operations' => [
                ['Shahnoza Rasulova', ['en' => 'Operations Director', 'ru' => 'Директор по операциям', 'uz' => 'Operatsiyalar direktori']],
                ['Bobur Kadirov', ['en' => 'Customs Broker', 'ru' => 'Таможенный брокер', 'uz' => 'Bojxona brokeri']],
                ['Elvira Ten', ['en' => 'Documentation Specialist', 'ru' => 'Специалист по документации', 'uz' => 'Hujjatlar boʻyicha mutaxassis']],
                ['Rustam Ismoilov', ['en' => 'Warehouse Coordinator', 'ru' => 'Координатор склада', 'uz' => 'Ombor koordinatori']],
            ],
        ];

        $rows = [];

        foreach ($members as $department => $people) {
            foreach ($people as $index => $person) {
                [$name, $position, $photo] = $person + [2 => null];

                $rows[] = [
                    'department_id' => $departments[$department] ?? null,
                    'name' => $name,
                    'position' => $position,
                    'photo' => $photo ? $this->storeImage($photo, 'team') : null,
                    'linkedin_url' => $department === 'leadership' ? 'https://www.linkedin.com/' : null,
                    'is_leader' => $department === 'leadership',
                    'sort_order' => $index,
                ];
            }
        }

        return $rows;
    }
}
