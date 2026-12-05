<?php

namespace Database\Seeders;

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
 * Fills the inner pages (about, solutions, team, vacancies, quote, contacts, certificates) with the EGS Group content.
 *
 * Safe to run again: settings only receive the keys they are missing, and the lists are only completed while their
 * tables hold nothing but seeded records (see {@see SeedsSiteContent::seedList()}), so content edited in the admin
 * panel is never overwritten or duplicated.
 */
class SitePagesSeeder extends Seeder
{
    use SeedsSiteContent;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings($this->settings());

        $this->seedList(ShippingRoute::class, $this->shippingRoutes(), fn (ShippingRoute $route): string => ($route->origin['en'] ?? '').' → '.($route->destination['en'] ?? ''));
        $this->seedList(Faq::class, $this->faqs(), fn (Faq $faq): string => $faq->question['en'] ?? '');
        $this->seedList(Department::class, $this->departments(), fn (Department $department): string => $department->slug);
        $this->seedList(TeamMember::class, $this->teamMembers(), fn (TeamMember $member): string => $member->name);
        $this->seedList(Vacancy::class, $this->vacancies(), fn (Vacancy $vacancy): string => $vacancy->title['en'] ?? '');
        $this->seedList(Certificate::class, $this->certificates(), fn (Certificate $certificate): string => $certificate->title['en'] ?? '');
        $this->seedList(Office::class, $this->offices(), fn (Office $office): string => $office->city['en'] ?? '');
    }

    /**
     * The settings groups, keyed by the group.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function settings(): array
    {
        return [
            'about_page' => [
                'intro' => [
                    'en' => 'EGS Group is an international logistics company that helps businesses build reliable supply chains. We organise road, rail, air, container and multimodal transport across the CIS, Europe, China, Asia, Turkey and other regions.',
                    'ru' => 'EGS Group — международная логистическая компания, которая помогает бизнесу выстраивать надёжные цепочки поставок. Мы организуем автомобильные, железнодорожные, авиационные, контейнерные и мультимодальные перевозки по СНГ, Европе, Китаю, Азии, Турции и другим регионам.',
                    'uz' => 'EGS Group — bizneslarga ishonchli taʼminot zanjirlarini qurishga yordam beradigan xalqaro logistika kompaniyasi. MDH, Yevropa, Xitoy, Osiyo, Turkiya va boshqa mintaqalar boʻylab avtomobil, temir yoʻl, havo, konteyner va multimodal tashishlarni tashkil qilamiz.',
                ],
                'title' => [
                    'en' => 'About the company',
                    'ru' => 'О компании',
                    'uz' => 'Kompaniya haqida',
                ],
                'values' => [
                    [
                        'text' => [
                            'en' => 'We commit only to what we can deliver — and deliver what we commit to.',
                            'ru' => 'Обещаем только то, что можем выполнить, — и выполняем обещанное.',
                            'uz' => 'Faqat bajara oladigan narsani vaʼda qilamiz — va vaʼdamizni bajaramiz.',
                        ],
                        'title' => [
                            'en' => 'Reliability',
                            'ru' => 'Надёжность',
                            'uz' => 'Ishonchlilik',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Clear pricing, honest timelines and real-time status at every stage.',
                            'ru' => 'Понятные цены, честные сроки и статус в реальном времени на каждом этапе.',
                            'uz' => 'Tushunarli narxlar, halol muddatlar va har bir bosqichda real vaqtdagi holat.',
                        ],
                        'title' => [
                            'en' => 'Transparency',
                            'ru' => 'Прозрачность',
                            'uz' => 'Shaffoflik',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'We treat every client’s cargo as our own and build relationships for years.',
                            'ru' => 'Относимся к грузу каждого клиента как к своему и строим отношения на годы.',
                            'uz' => 'Har bir mijozning yukiga oʻzimiznikidek qaraymiz va yillarga choʻziladigan munosabatlar quramiz.',
                        ],
                        'title' => [
                            'en' => 'Partnership',
                            'ru' => 'Партнёрство',
                            'uz' => 'Hamkorlik',
                        ],
                    ],
                ],
                'faq_text' => [
                    'en' => 'Can’t find what you’re looking for? Our team replies within one business day.',
                    'ru' => 'Не нашли ответ? Наша команда отвечает в течение одного рабочего дня.',
                    'uz' => 'Javob topa olmadingizmi? Jamoamiz bir ish kuni ichida javob beradi.',
                ],
                'video_url' => 'https://www.youtube.com/watch?v=VGY5XoPUmP4',
                'milestones' => [
                    [
                        'text' => [
                            'en' => 'EGS Group opens its office in Tashkent and starts organising freight transport.',
                            'ru' => 'EGS Group открывает офис в Ташкенте и начинает организовывать грузоперевозки.',
                            'uz' => 'EGS Group Toshkentda ofis ochadi va yuk tashishlarni tashkil qilishni boshlaydi.',
                        ],
                        'year' => '2013',
                        'title' => [
                            'en' => 'Company founded',
                            'ru' => 'Основание компании',
                            'uz' => 'Kompaniyaga asos solindi',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Three subsidiaries, a team of 30+ people and more than 2,000 shipments.',
                            'ru' => 'Три дочерние компании, команда 30+ человек и более 2 000 перевозок.',
                            'uz' => 'Uchta shoʻba kompaniya, 30 dan ortiq xodim va 2 000 dan ortiq tashish.',
                        ],
                        'year' => '2020',
                        'title' => [
                            'en' => 'A group of companies',
                            'ru' => 'Группа компаний',
                            'uz' => 'Kompaniyalar guruhi',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'We open an office in Istanbul; the team grows to 50+ people and shipments pass 5,000.',
                            'ru' => 'Открываем офис в Стамбуле: команда выросла до 50+ человек, перевозок — более 5 000.',
                            'uz' => 'Istanbulda ofis ochamiz: jamoa 50 kishidan oshdi, tashishlar soni 5 000 dan oshdi.',
                        ],
                        'year' => '2022',
                        'title' => [
                            'en' => 'Office in Turkey',
                            'ru' => 'Офис в Турции',
                            'uz' => 'Turkiyadagi ofis',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'New offices in the Moscow region and Vilnius, a team of 100+ people and more than 9,000 shipments.',
                            'ru' => 'Новые офисы в Подмосковье и Вильнюсе, команда 100+ человек и более 9 000 перевозок.',
                            'uz' => 'Moskva viloyati va Vilnyusda yangi ofislar, 100 dan ortiq xodim va 9 000 dan ortiq tashish.',
                        ],
                        'year' => '2023',
                        'title' => [
                            'en' => 'Offices in Russia and Lithuania',
                            'ru' => 'Офисы в России и Литве',
                            'uz' => 'Rossiya va Litvadagi ofislar',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => '150+ employees, 4 international and 12 regional offices, and more than 13,000 shipments a year.',
                            'ru' => '150+ сотрудников, 4 международных и 12 региональных офисов и более 13 000 перевозок за год.',
                            'uz' => '150 dan ortiq xodim, 4 ta xalqaro va 12 ta hududiy ofis, yiliga 13 000 dan ortiq tashish.',
                        ],
                        'year' => '2025',
                        'title' => [
                            'en' => 'An international network',
                            'ru' => 'Международная сеть',
                            'uz' => 'Xalqaro tarmoq',
                        ],
                    ],
                ],
                'story_text' => [
                    'en' => 'Since 2013 EGS Group has organised road, rail, air, container and multimodal transport — more than 13,000 shipments in 2025 alone, with one manager responsible for your cargo from pickup to delivery.',
                    'ru' => 'С 2013 года EGS Group организует авто-, ж/д, авиа-, контейнерные и мультимодальные перевозки — только в 2025 году более 13 000 перевозок, и за ваш груз от забора до доставки отвечает один менеджер.',
                    'uz' => '2013-yildan beri EGS Group avtomobil, temir yoʻl, havo, konteyner va multimodal tashishlarni tashkil qiladi — faqat 2025-yilda 13 000 dan ortiq tashish, yukingiz uchun esa olib ketishdan yetkazishgacha bitta menejer javob beradi.',
                ],
                'faq_heading' => [
                    'en' => "Questions,\nanswered.",
                    'ru' => "Ответы\nна вопросы.",
                    'uz' => "Savollarga\njavoblar.",
                ],
                'video_title' => [
                    'en' => 'EGS Group in one video',
                    'ru' => 'EGS Group в одном видео',
                    'uz' => 'EGS Group bitta videoda',
                ],
                'numbers_text' => [
                    'en' => 'Figures we are proud of — and that our clients feel in every shipment.',
                    'ru' => 'Цифры, которыми мы гордимся, — и которые клиенты ощущают в каждой перевозке.',
                    'uz' => 'Biz faxrlanadigan raqamlar — mijozlarimiz ularni har bir yukda his qiladi.',
                ],
                'story_points' => [
                    [
                        'text' => [
                            'en' => 'One dedicated manager for every shipment',
                            'ru' => 'Персональный менеджер для каждой перевозки',
                            'uz' => 'Har bir yuk uchun shaxsiy menejer',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Offices in Uzbekistan, Turkey, Russia, Lithuania and Korea',
                            'ru' => 'Офисы в Узбекистане, Турции, России, Литве и Корее',
                            'uz' => 'Oʻzbekiston, Turkiya, Rossiya, Litva va Koreyadagi ofislar',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Real-time cargo tracking in our own Zanjeer system',
                            'ru' => 'Отслеживание грузов в реальном времени в собственной системе Zanjeer',
                            'uz' => 'Oʻzimizning Zanjeer tizimida yuklarni real vaqtda kuzatish',
                        ],
                    ],
                ],
                'video_poster' => $this->storeImage('about-video-poster-truck.jpg', 'site'),
                'mission_quote' => [
                    'en' => 'To make international logistics reliable, clear and manageable for business.',
                    'ru' => 'Делать международную логистику надёжной, понятной и управляемой для бизнеса.',
                    'uz' => 'Xalqaro logistikani biznes uchun ishonchli, tushunarli va boshqariladigan qilish.',
                ],
                'story_heading' => [
                    'en' => 'Cargo across three continents, managed by one team.',
                    'ru' => 'Грузы на трёх континентах под управлением одной команды.',
                    'uz' => 'Uch qitʼadagi yuklar — bitta jamoa boshqaruvida.',
                ],
                'video_caption' => [
                    'en' => 'EGS Group · Corporate film',
                    'ru' => 'EGS Group · Корпоративный фильм',
                    'uz' => 'EGS Group · Korporativ film',
                ],
                'mission_author' => [
                    'en' => 'Leadership team',
                    'ru' => 'Команда руководителей',
                    'uz' => 'Rahbariyat jamoasi',
                ],
                'video_duration' => '02:36',
                'leadership_text' => [
                    'en' => 'Experienced leaders who have built EGS Group into a trusted international logistics partner.',
                    'ru' => 'Опытные руководители, которые сделали EGS Group надёжным международным логистическим партнёром.',
                    'uz' => 'EGS Groupni ishonchli xalqaro logistika hamkoriga aylantirgan tajribali rahbarlar.',
                ],
                'milestones_text' => [
                    'en' => 'From a single office in Tashkent to an international network — the key moments of our growth.',
                    'ru' => 'От одного офиса в Ташкенте до международной сети — ключевые моменты нашего роста.',
                    'uz' => 'Toshkentdagi bitta ofisdan xalqaro tarmoqqacha — oʻsishimizning asosiy lahzalari.',
                ],
                'numbers_heading' => [
                    'en' => "Scale you can\nrely on.",
                    'ru' => "Масштаб, на который\nможно положиться.",
                    'uz' => "Ishonsa boʻladigan\nmiqyos.",
                ],
                'leadership_heading' => [
                    'en' => "The people behind\nevery route.",
                    'ru' => "Люди, которые стоят\nза каждым маршрутом.",
                    'uz' => "Har bir yoʻnalish ortidagi\ninsonlar.",
                ],
                'milestones_heading' => [
                    'en' => "Milestones that\nshaped EGS.",
                    'ru' => "Вехи, которые\nсформировали EGS.",
                    'uz' => "EGSni shakllantirgan\nbosqichlar.",
                ],
                'mission_author_note' => [
                    'en' => 'EGS Group',
                    'ru' => 'EGS Group',
                    'uz' => 'EGS Group',
                ],
                'mission_quote_muted' => [
                    'en' => 'We take on the complexity of transport so our clients can focus on growth and their own goals.',
                    'ru' => "Мы берём на себя сложность перевозок, чтобы наши клиенты могли \nсосредоточиться на развитии и своих целях.",
                    'uz' => 'Biz tashish murakkabligini oʻz zimmamizga olamiz — mijozlarimiz esa rivojlanish va oʻz maqsadlariga eʼtibor qaratadi.',
                ],
            ],
            'solutions_page' => [
                'intro' => [
                    'en' => 'Road, rail, air, container, multimodal and courier transport — each tailored to your cargo, timing and budget.',
                    'ru' => 'Авто-, ж/д, авиа-, контейнерные, мультимодальные и курьерские перевозки — каждая под ваш груз, сроки и бюджет.',
                    'uz' => 'Avtomobil, temir yoʻl, havo, konteyner, multimodal va kuryerlik tashishlari — har biri yukingiz, muddat va byudjetingizga moslab.',
                ],
                'steps' => [
                    [
                        'text' => [
                            'en' => 'Tell us the route, cargo and dates — via the form, phone or Telegram.',
                            'ru' => 'Расскажите о маршруте, грузе и сроках — через форму, по телефону или в Telegram.',
                            'uz' => 'Yoʻnalish, yuk va muddatlar haqida ayting — forma, telefon yoki Telegram orqali.',
                        ],
                        'title' => [
                            'en' => 'Send a request',
                            'ru' => 'Оставьте заявку',
                            'uz' => 'Soʻrov yuboring',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Within 2 working hours you receive a price and the best transport option.',
                            'ru' => 'В течение 2 рабочих часов вы получите цену и лучший вариант перевозки.',
                            'uz' => '2 ish soati ichida narx va eng yaxshi tashish variantini olasiz.',
                        ],
                        'title' => [
                            'en' => 'Get a fixed quote',
                            'ru' => 'Получите фиксированную цену',
                            'uz' => 'Qatʼiy narxni oling',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Pickup, documents, customs and route monitoring by your manager.',
                            'ru' => 'Забор груза, документы, таможня и контроль маршрута — за вашим менеджером.',
                            'uz' => 'Yukni olish, hujjatlar, bojxona va yoʻnalish nazorati — menejeringiz zimmasida.',
                        ],
                        'title' => [
                            'en' => 'We handle the rest',
                            'ru' => 'Остальное — на нас',
                            'uz' => 'Qolgani bizning zimmamizda',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'We track your cargo in real time and update you at every stage — right up to the door.',
                            'ru' => 'Мы отслеживаем груз в реальном времени и сообщаем статус на каждом этапе — до самой двери.',
                            'uz' => 'Yukingizni real vaqtda kuzatamiz va har bir bosqichda holat haqida xabar beramiz — eshigingizgacha.',
                        ],
                        'title' => [
                            'en' => 'Track to delivery',
                            'ru' => 'Следите до доставки',
                            'uz' => 'Yetkazilguncha kuzating',
                        ],
                    ],
                ],
                'title' => [
                    'en' => 'Solutions',
                    'ru' => 'Услуги',
                    'uz' => 'Xizmatlar',
                ],
                'steps_text' => [
                    'en' => 'No paperwork on your side and no surprises on the invoice — we take care of the whole chain.',
                    'ru' => 'Никакой бумажной работы с вашей стороны и никаких сюрпризов в счёте — всю цепочку берём на себя.',
                    'uz' => 'Siz tomondan hech qanday qogʻozbozlik va hisobda kutilmagan narsalar yoʻq — butun zanjirni oʻzimiz boshqaramiz.',
                ],
                'routes_text' => [
                    'en' => 'Regular departures on our main corridors. Need something else? We build custom routes too.',
                    'ru' => 'Регулярные отправки по основным коридорам. Нужно что-то другое? Построим индивидуальный маршрут.',
                    'uz' => 'Asosiy yoʻlaklarimizda muntazam joʻnatmalar. Boshqa yoʻnalish kerakmi? Alohida yoʻnalish ham tuzamiz.',
                ],
                'steps_heading' => [
                    'en' => "From request to\ndelivery in 4 steps.",
                    'ru' => "От заявки до доставки\nза 4 шага.",
                    'uz' => "Soʻrovdan yetkazishgacha\n4 qadamda.",
                ],
                'routes_heading' => [
                    'en' => "Routes we run\nevery week.",
                    'ru' => "Маршруты, по которым\nмы ездим каждую неделю.",
                    'uz' => "Har hafta qatnaydigan\nyoʻnalishlarimiz.",
                ],
            ],
            'solution_page' => [
                'quote_text' => [
                    'en' => 'Leave your route and cargo details — your manager will call back with a fixed price and the best option.',
                    'ru' => 'Оставьте маршрут и данные о грузе — менеджер перезвонит с фиксированной ценой и лучшим вариантом.',
                    'uz' => 'Yoʻnalish va yuk haqidagi maʼlumotlarni qoldiring — menejer qatʼiy narx va eng yaxshi variant bilan qayta qoʻngʻiroq qiladi.',
                ],
                'quote_points' => [
                    [
                        'text' => [
                            'en' => 'Fixed price, no hidden fees',
                            'ru' => 'Фиксированная цена без скрытых платежей',
                            'uz' => 'Yashirin toʻlovlarsiz qatʼiy narx',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Free consultation on documents',
                            'ru' => 'Бесплатная консультация по документам',
                            'uz' => 'Hujjatlar boʻyicha bepul maslahat',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Reply within 2 working hours',
                            'ru' => 'Ответ в течение 2 рабочих часов',
                            'uz' => '2 ish soati ichida javob',
                        ],
                    ],
                ],
                'other_heading' => [
                    'en' => "Explore more\nways to ship.",
                    'ru' => "Другие способы\nдоставки.",
                    'uz' => "Yetkazishning\nboshqa usullari.",
                ],
            ],
            'team_page' => [
                'intro' => [
                    'en' => 'The people who turn complex tasks into effective solutions.',
                    'ru' => 'Люди, которые превращают сложные задачи в эффективные решения.',
                    'uz' => 'Murakkab vazifalarni samarali yechimlarga aylantiradigan insonlar.',
                ],
                'title' => [
                    'en' => 'Our team',
                    'ru' => 'Наша команда',
                    'uz' => 'Jamoamiz',
                ],
                'join_text' => [
                    'en' => 'We are growing and always open to people who love logistics, clear processes and solving real problems for clients.',
                    'ru' => 'Мы растём и всегда рады людям, которые любят логистику, понятные процессы и решение реальных задач клиентов.',
                    'uz' => 'Biz oʻsib bormoqdamiz va logistikani, aniq jarayonlarni hamda mijozlarning real muammolarini hal qilishni yaxshi koʻradigan insonlarga doim ochiqmiz.',
                ],
                'life_text' => [
                    'en' => 'Workshops, team trips, late nights before peak season — and a lot of shared wins along the way.',
                    'ru' => 'Воркшопы, командные поездки, поздние вечера перед высоким сезоном — и много общих побед.',
                    'uz' => 'Seminarlar, jamoaviy sayohatlar, mavsum oldidan kech tunlar — va koʻplab umumiy gʻalabalar.',
                ],
                'join_image' => $this->storeImage('advantage-experience.jpg', 'site'),
                'life_photos' => [
                    $this->storeImage('egs-life-1.jpg', 'team-life'),
                    $this->storeImage('egs-life-2.jpg', 'team-life'),
                    $this->storeImage('egs-life-3.jpg', 'team-life'),
                    $this->storeImage('egs-life-4.jpg', 'team-life'),
                    $this->storeImage('egs-life-5.jpg', 'team-life'),
                    $this->storeImage('egs-life-6.jpg', 'team-life'),
                ],
                'join_heading' => [
                    'en' => "Want to join\nEGS Group?",
                    'ru' => "Хотите в команду\nEGS Group?",
                    'uz' => "EGS Group jamoasiga\nqoʻshilmoqchimisiz?",
                ],
                'life_heading' => [
                    'en' => 'Life at EGS.',
                    'ru' => 'Жизнь в EGS.',
                    'uz' => 'EGSdagi hayot.',
                ],
                'people_heading' => [
                    'en' => "People who move\nyour cargo.",
                    'ru' => "Люди, которые\nвезут ваш груз.",
                    'uz' => "Yukingizni yetkazadigan\ninsonlar.",
                ],
            ],
            'vacancies_page' => [
                'intro' => [
                    'en' => "Become part of the international EGS Group team. Discover new opportunities for professional development and career growth.\nFollow the link t.me/EGS_Talent_Community",
                    'ru' => "Станьте частью международной команды EGS Group. Откройте новые возможности для профессионального развития и карьерного роста.\nПереходите по ссылке t.me/EGS_Talent_Community",
                    'uz' => "EGS Group xalqaro jamoasining bir qismiga aylaning. Kasbiy rivojlanish va karyera oʻsishi uchun yangi imkoniyatlarni kashf eting.\nHavola orqali oʻting: t.me/EGS_Talent_Community",
                ],
                'perks' => [
                    [
                        'icon' => 'trending-up',
                        'text' => [
                            'en' => 'Mentoring, internal training and promotions based on results.',
                            'ru' => 'Наставничество, внутреннее обучение и повышение по результатам.',
                            'uz' => 'Murabbiylik, ichki oʻqitish va natijalarga koʻra lavozim oshishi.',
                        ],
                        'title' => [
                            'en' => 'Career growth',
                            'ru' => 'Карьерный рост',
                            'uz' => 'Karyera oʻsishi',
                        ],
                    ],
                    [
                        'icon' => 'globe',
                        'text' => [
                            'en' => 'Work with partners around the world and offices in 5 countries.',
                            'ru' => 'Работа с партнёрами по всему миру и офисы в 5 странах.',
                            'uz' => 'Butun dunyodagi hamkorlar bilan ishlash va 5 ta davlatdagi ofislar.',
                        ],
                        'title' => [
                            'en' => 'International exposure',
                            'ru' => 'Международный опыт',
                            'uz' => 'Xalqaro tajriba',
                        ],
                    ],
                    [
                        'icon' => 'shield-check',
                        'text' => [
                            'en' => 'Full social package, stable salary and bonuses for results.',
                            'ru' => 'Полный соцпакет, стабильная зарплата и бонусы за результат.',
                            'uz' => 'Toʻliq ijtimoiy paket, barqaror maosh va natija uchun bonuslar.',
                        ],
                        'title' => [
                            'en' => 'Official employment',
                            'ru' => 'Официальное трудоустройство',
                            'uz' => 'Rasmiy ishga joylashish',
                        ],
                    ],
                    [
                        'icon' => 'users',
                        'text' => [
                            'en' => 'Team trips, holidays together and a modern office in Tashkent.',
                            'ru' => 'Командные поездки, общие праздники и современный офис в Ташкенте.',
                            'uz' => 'Jamoaviy sayohatlar, birgalikdagi bayramlar va Toshkentdagi zamonaviy ofis.',
                        ],
                        'title' => [
                            'en' => 'Strong team culture',
                            'ru' => 'Сильная командная культура',
                            'uz' => 'Kuchli jamoaviy madaniyat',
                        ],
                    ],
                ],
                'title' => [
                    'en' => 'Vacancies',
                    'ru' => 'Вакансии',
                    'uz' => 'Boʻsh ish oʻrinlari',
                ],
                'cv_url' => 'https://hh.uz/',
                'empty_text' => [
                    'en' => 'Send us your CV anyway — we will get in touch as soon as a suitable position opens up.',
                    'ru' => 'Всё равно пришлите резюме — мы свяжемся с вами, как только появится подходящая вакансия.',
                    'uz' => 'Baribir rezyumengizni yuboring — mos lavozim ochilishi bilan siz bilan bogʻlanamiz.',
                ],
                'perks_text' => [
                    'en' => 'We invest in people: clear roles, real responsibility and room to move between offices and departments.',
                    'ru' => 'Мы вкладываемся в людей: понятные роли, реальная ответственность и возможность переходить между офисами и отделами.',
                    'uz' => 'Biz insonlarga sarmoya kiritamiz: aniq vazifalar, haqiqiy masʼuliyat va ofislar hamda boʻlimlar oʻrtasida oʻtish imkoniyati.',
                ],
                'empty_heading' => [
                    'en' => 'No open positions right now',
                    'ru' => 'Сейчас открытых вакансий нет',
                    'uz' => 'Hozircha boʻsh ish oʻrinlari yoʻq',
                ],
                'perks_heading' => [
                    'en' => "Grow with an\ninternational team.",
                    'ru' => "Растите вместе\nс международной командой.",
                    'uz' => "Xalqaro jamoa bilan\nbirga oʻsing.",
                ],
            ],
            'quote_page' => [
                'intro' => [
                    'en' => 'Two short steps, about 2 minutes. A manager replies with a fixed price within 2 working hours.',
                    'ru' => 'Два коротких шага, около 2 минут. Менеджер ответит фиксированной ценой в течение 2 рабочих часов.',
                    'uz' => 'Ikki qisqa qadam, taxminan 2 daqiqa. Menejer 2 ish soati ichida qatʼiy narx bilan javob beradi.',
                ],
                'steps' => [
                    [
                        'text' => [
                            'en' => 'A logistics manager checks the route, cargo and the best transport option.',
                            'ru' => 'Менеджер по логистике проверяет маршрут, груз и лучший вариант перевозки.',
                            'uz' => 'Logistika menejeri yoʻnalish, yuk va eng yaxshi tashish variantini tekshiradi.',
                        ],
                        'title' => [
                            'en' => 'We review your request',
                            'ru' => 'Мы изучаем заявку',
                            'uz' => 'Soʻrovingizni koʻrib chiqamiz',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'By phone or email within 2 working hours — no hidden fees.',
                            'ru' => 'По телефону или email в течение 2 рабочих часов — без скрытых платежей.',
                            'uz' => 'Telefon yoki email orqali 2 ish soati ichida — yashirin toʻlovlarsiz.',
                        ],
                        'title' => [
                            'en' => 'You get a fixed quote',
                            'ru' => 'Вы получаете фиксированную цену',
                            'uz' => 'Qatʼiy narxni olasiz',
                        ],
                    ],
                    [
                        'text' => [
                            'en' => 'Pickup, documents, customs and tracking until delivery.',
                            'ru' => 'Забор груза, документы, таможня и отслеживание до доставки.',
                            'uz' => 'Yukni olish, hujjatlar, bojxona va yetkazilgunga qadar kuzatish.',
                        ],
                        'title' => [
                            'en' => 'We handle the rest',
                            'ru' => 'Остальное — на нас',
                            'uz' => 'Qolgani bizning zimmamizda',
                        ],
                    ],
                ],
                'title' => [
                    'en' => "Get a shipping quote\nfor your cargo",
                    'ru' => "Рассчитайте стоимость\nперевозки груза",
                    'uz' => "Yukingizni tashish\nnarxini hisoblang",
                ],
                'trust' => [
                    [
                        'label' => [
                            'en' => 'years on the market',
                            'ru' => 'лет на рынке',
                            'uz' => 'yil bozorda',
                        ],
                        'value' => '13+',
                    ],
                    [
                        'label' => [
                            'en' => 'clients served',
                            'ru' => 'клиентов',
                            'uz' => 'mijoz',
                        ],
                        'value' => '10 000+',
                    ],
                    [
                        'label' => [
                            'en' => 'countries with offices',
                            'ru' => 'стран с офисами',
                            'uz' => 'ofisli davlatlar',
                        ],
                        'value' => '5',
                    ],
                ],
                'talk_note' => [
                    'en' => 'Mon–Fri, 09:00–18:00 · replies in Telegram within 15 min',
                    'ru' => 'Пн–Пт, 09:00–18:00 · в Telegram отвечаем за 15 минут',
                    'uz' => 'Du–Ju, 09:00–18:00 · Telegramda 15 daqiqada javob beramiz',
                ],
            ],
            'contacts_page' => [
                'intro' => [
                    'en' => 'Questions about a shipment or a new route? Call or write to us: we answer questions within one business day and send a price quote within 2 working hours.',
                    'ru' => 'Вопросы о перевозке или новом маршруте? Позвоните или напишите нам: на вопросы отвечаем в течение одного рабочего дня, а расчёт стоимости присылаем в течение 2 рабочих часов.',
                    'uz' => 'Yuk yoki yangi yoʻnalish boʻyicha savollar bormi? Qoʻngʻiroq qiling yoki yozing: savollarga bir ish kuni ichida javob beramiz, narx hisob-kitobini esa 2 ish soati ichida yuboramiz.',
                ],
                'title' => [
                    'en' => 'Contacts',
                    'ru' => 'Контакты',
                    'uz' => 'Kontaktlar',
                ],
                'form_text' => [
                    'en' => 'General questions, partnerships, media or feedback — we reply within one business day.',
                    'ru' => 'Общие вопросы, партнёрство, СМИ или отзывы — отвечаем в течение одного рабочего дня.',
                    'uz' => 'Umumiy savollar, hamkorlik, OAV yoki fikr-mulohazalar — bir ish kuni ichida javob beramiz.',
                ],
                'quote_text' => [
                    'en' => 'Use the quote form — you get a fixed price within 2 working hours.',
                    'ru' => 'Заполните форму расчёта — фиксированная цена придёт в течение 2 рабочих часов.',
                    'uz' => 'Hisoblash formasidan foydalaning — qatʼiy narxni 2 ish soati ichida olasiz.',
                ],
                'form_heading' => [
                    'en' => 'Write to us',
                    'ru' => 'Напишите нам',
                    'uz' => 'Bizga yozing',
                ],
                'offices_text' => [
                    'en' => 'Choose a city to see the office location, address and opening hours.',
                    'ru' => 'Выберите город, чтобы увидеть офис на карте, адрес и часы работы.',
                    'uz' => 'Ofis joylashuvi, manzili va ish vaqtini koʻrish uchun shaharni tanlang.',
                ],
                'quote_heading' => [
                    'en' => 'Need a price for a shipment?',
                    'ru' => 'Нужна стоимость перевозки?',
                    'uz' => 'Yuk tashish narxi kerakmi?',
                ],
                'offices_heading' => [
                    'en' => "Five countries.\nOne network.",
                    'ru' => "Пять стран.\nОдна сеть.",
                    'uz' => "Beshta davlat.\nBitta tarmoq.",
                ],
            ],
            'certificates_page' => [
                'intro' => [
                    'en' => 'Professionalism backed by documents.',
                    'ru' => 'Профессионализм, подтверждённый документами.',
                    'uz' => 'Hujjatlar bilan tasdiqlangan professionallik.',
                ],
                'title' => [
                    'en' => "Certificates &\nlicenses",
                    'ru' => "Сертификаты\nи лицензии",
                    'uz' => "Sertifikatlar\nva litsenziyalar",
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function shippingRoutes(): array
    {
        return [
            [
                'origin' => [
                    'en' => 'China',
                    'ru' => 'Китай',
                    'uz' => 'Xitoy',
                ],
                'destination' => [
                    'en' => 'Uzbekistan',
                    'ru' => 'Узбекистан',
                    'uz' => 'Oʻzbekiston',
                ],
                'transport_modes' => [
                    TransportMode::Road,
                    TransportMode::Rail,
                    TransportMode::Air,
                ],
                'transit_time' => [
                    'en' => '10–15 days by truck',
                    'ru' => '10–15 дней фурой',
                    'uz' => 'fura bilan 10–15 kun',
                ],
                'sort_order' => 0,
            ],
            [
                'origin' => [
                    'en' => 'Turkey',
                    'ru' => 'Турция',
                    'uz' => 'Turkiya',
                ],
                'destination' => [
                    'en' => 'Uzbekistan',
                    'ru' => 'Узбекистан',
                    'uz' => 'Oʻzbekiston',
                ],
                'transport_modes' => [
                    TransportMode::Road,
                    TransportMode::Ocean,
                ],
                'transit_time' => [
                    'en' => '8–14 days by truck',
                    'ru' => '8–14 дней фурой',
                    'uz' => 'fura bilan 8–14 kun',
                ],
                'sort_order' => 1,
            ],
            [
                'origin' => [
                    'en' => 'Europe',
                    'ru' => 'Европа',
                    'uz' => 'Yevropa',
                ],
                'destination' => [
                    'en' => 'Uzbekistan',
                    'ru' => 'Узбекистан',
                    'uz' => 'Oʻzbekiston',
                ],
                'transport_modes' => [
                    TransportMode::Road,
                    TransportMode::Rail,
                ],
                'transit_time' => [
                    'en' => '12–20 days by truck',
                    'ru' => '12–20 дней фурой',
                    'uz' => 'fura bilan 12–20 kun',
                ],
                'sort_order' => 2,
            ],
            [
                'origin' => [
                    'en' => 'Russia and the CIS',
                    'ru' => 'Россия и СНГ',
                    'uz' => 'Rossiya va MDH',
                ],
                'destination' => [
                    'en' => 'Uzbekistan',
                    'ru' => 'Узбекистан',
                    'uz' => 'Oʻzbekiston',
                ],
                'transport_modes' => [
                    TransportMode::Road,
                    TransportMode::Rail,
                ],
                'transit_time' => [
                    'en' => '6–10 days by truck',
                    'ru' => '6–10 дней фурой',
                    'uz' => 'fura bilan 6–10 kun',
                ],
                'sort_order' => 3,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function faqs(): array
    {
        return [
            [
                'question' => [
                    'en' => 'How do I calculate the cost of shipping?',
                    'ru' => 'Как рассчитать стоимость перевозки?',
                    'uz' => 'Tashish narxini qanday hisoblash mumkin?',
                ],
                'answer' => [
                    'en' => 'Send us the route, cargo type, weight and dimensions through the quote form or call your manager. We compare carriers and transport modes and come back with a detailed estimate within 2 working hours.',
                    'ru' => 'Отправьте маршрут, тип груза, вес и габариты через форму расчёта или позвоните менеджеру. Мы сравним перевозчиков и виды транспорта и пришлём подробный расчёт в течение 2 рабочих часов.',
                    'uz' => 'Yoʻnalish, yuk turi, ogʻirligi va oʻlchamlarini hisoblash formasi orqali yuboring yoki menejerga qoʻngʻiroq qiling. Biz tashuvchilar va transport turlarini solishtirib, batafsil hisob-kitobni 2 ish soati ichida yuboramiz.',
                ],
                'sort_order' => 0,
            ],
            [
                'question' => [
                    'en' => 'Which countries and routes does EGS Group serve?',
                    'ru' => 'В какие страны и по каким маршрутам работает EGS Group?',
                    'uz' => 'EGS Group qaysi davlatlar va yoʻnalishlarda ishlaydi?',
                ],
                'answer' => [
                    'en' => 'Our directions are China, Turkey, Russia, Europe, South Korea, Kazakhstan and the rest of Central Asia — to and from Uzbekistan. Besides our head office in Tashkent we have offices in Turkey, Russia, Lithuania and Korea, and we build other routes on request.',
                    'ru' => 'Наши направления — Китай, Турция, Россия, Европа, Южная Корея, Казахстан и другие страны Центральной Азии: грузы идут в Узбекистан и из Узбекистана. Кроме головного офиса в Ташкенте, у нас есть офисы в Турции, России, Литве и Корее, а другие маршруты строим по запросу.',
                    'uz' => 'Yoʻnalishlarimiz — Xitoy, Turkiya, Rossiya, Yevropa, Janubiy Koreya, Qozogʻiston va Markaziy Osiyoning boshqa davlatlari: yuklar Oʻzbekistonga va Oʻzbekistondan tashiladi. Toshkentdagi bosh ofisdan tashqari Turkiya, Rossiya, Litva va Koreyada ofislarimiz bor, boshqa yoʻnalishlarni esa soʻrov boʻyicha quramiz.',
                ],
                'sort_order' => 1,
            ],
            [
                'question' => [
                    'en' => 'How can I track the status of my cargo?',
                    'ru' => 'Как отслеживать статус груза?',
                    'uz' => 'Yukim holatini qanday kuzatish mumkin?',
                ],
                'answer' => [
                    'en' => 'We track every shipment in real time in our own Zanjeer system, which combines data from several sources. Your manager tells you about every border crossing and before delivery, and you can ask for the cargo status at any time.',
                    'ru' => 'Мы отслеживаем каждую перевозку в реальном времени в собственной системе Zanjeer, которая собирает данные из нескольких источников. Менеджер сообщает вам о каждом пересечении границы и перед доставкой, а статус груза можно уточнить у него в любой момент.',
                    'uz' => 'Har bir tashishni bir nechta manbadan maʼlumot yigʻadigan oʻzimizning Zanjeer tizimida real vaqtda kuzatamiz. Menejer har bir chegaradan oʻtishda va yetkazishdan oldin sizga xabar beradi, yuk holatini esa undan istalgan vaqtda bilib olishingiz mumkin.',
                ],
                'sort_order' => 2,
            ],
            [
                'question' => [
                    'en' => 'What documents are needed for international shipping?',
                    'ru' => 'Какие документы нужны для международной перевозки?',
                    'uz' => 'Xalqaro tashish uchun qanday hujjatlar kerak?',
                ],
                'answer' => [
                    'en' => 'Usually a commercial invoice, a packing list and a contract with the buyer; depending on the cargo, also certificates of origin or conformity. We prepare the CMR, TIR and customs declarations ourselves and tell you exactly what is missing.',
                    'ru' => 'Обычно это инвойс, упаковочный лист и контракт с покупателем, а в зависимости от груза — сертификаты происхождения или соответствия. CMR, TIR и таможенные декларации мы готовим сами и точно скажем, чего не хватает.',
                    'uz' => 'Odatda invoys, qadoqlash varaqasi va xaridor bilan shartnoma, yuk turiga qarab esa kelib chiqish yoki muvofiqlik sertifikatlari kerak boʻladi. CMR, TIR va bojxona deklaratsiyalarini oʻzimiz tayyorlaymiz va nima yetishmayotganini aniq aytamiz.',
                ],
                'sort_order' => 3,
            ],
            [
                'question' => [
                    'en' => 'Do you handle customs clearance?',
                    'ru' => 'Вы занимаетесь таможенным оформлением?',
                    'uz' => 'Bojxona rasmiylashtiruvini bajarasizmi?',
                ],
                'answer' => [
                    'en' => 'Yes. Our customs clearance specialists prepare the documents for export, transit and import, calculate duties and VAT in advance and keep you informed about every step.',
                    'ru' => 'Да. Наши специалисты по таможенному оформлению готовят документы при экспорте, транзите и импорте, заранее рассчитывают пошлины и НДС и держат вас в курсе каждого шага.',
                    'uz' => 'Ha. Bojxona rasmiylashtiruvi boʻyicha mutaxassislarimiz eksport, tranzit va import hujjatlarini tayyorlaydi, boj va QQSni oldindan hisoblaydi hamda har bir qadamdan xabardor qiladi.',
                ],
                'sort_order' => 4,
            ],
            [
                'question' => [
                    'en' => 'Can my cargo be insured?',
                    'ru' => 'Можно ли застраховать груз?',
                    'uz' => 'Yukni sugʻurta qilish mumkinmi?',
                ],
                'answer' => [
                    'en' => 'Yes. We arrange cargo insurance with partner insurers for the full value of the goods and the whole route, door to door. The cost is included in your quote on request.',
                    'ru' => 'Да. Мы оформляем страхование груза у партнёров-страховщиков на полную стоимость товара и весь маршрут «от двери до двери». По запросу стоимость включается в расчёт.',
                    'uz' => 'Ha. Hamkor sugʻurta kompaniyalari orqali yukni tovarning toʻliq qiymatiga va butun yoʻnalishga — eshikdan eshikkacha sugʻurta qilamiz. Soʻrov boʻyicha narxi hisob-kitobga kiritiladi.',
                ],
                'sort_order' => 5,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function departments(): array
    {
        return [
            [
                'name' => [
                    'en' => 'Leadership',
                    'ru' => 'Руководство',
                    'uz' => 'Rahbariyat',
                ],
                'slug' => 'leadership',
                'sort_order' => 0,
            ],
            [
                'name' => [
                    'en' => 'IT',
                    'ru' => 'IT',
                    'uz' => 'IT',
                ],
                'slug' => 'it',
                'sort_order' => 1,
            ],
            [
                'name' => [
                    'en' => 'Finance',
                    'ru' => 'Финансы',
                    'uz' => 'Moliya',
                ],
                'slug' => 'finance',
                'sort_order' => 2,
            ],
            [
                'name' => [
                    'en' => 'Sales',
                    'ru' => 'Продажи',
                    'uz' => 'Savdo',
                ],
                'slug' => 'sales',
                'sort_order' => 3,
            ],
            [
                'name' => [
                    'en' => 'Logistics',
                    'ru' => 'Логистика',
                    'uz' => 'Logistika',
                ],
                'slug' => 'logistics',
                'sort_order' => 4,
            ],
            [
                'name' => [
                    'en' => 'Operations',
                    'ru' => 'Операции',
                    'uz' => 'Operatsiyalar',
                ],
                'slug' => 'operations',
                'sort_order' => 5,
            ],
        ];
    }

    /**
     * The people of the team page; the leaders are also shown on the about page.
     *
     * @return list<array<string, mixed>>
     */
    protected function teamMembers(): array
    {
        $departments = Department::query()->pluck('id', 'slug');

        return [
            [
                'department_id' => $departments['leadership'] ?? null,
                'name' => 'Rasulkhon Shukurov',
                'position' => [
                    'en' => 'Chief Executive Officer',
                    'ru' => 'Генеральный директор',
                    'uz' => 'Bosh direktor',
                ],
                'photo' => $this->storeImage('leader-shukurov.jpg', 'team'),
                'linkedin_url' => null,
                'is_leader' => true,
                'sort_order' => 0,
            ],
            [
                'department_id' => $departments['leadership'] ?? null,
                'name' => 'Gofur Saparov',
                'position' => [
                    'en' => 'Chief Financial Officer',
                    'ru' => 'Финансовый директор',
                    'uz' => 'Moliya direktori',
                ],
                'photo' => $this->storeImage('leader-saparov.jpg', 'team'),
                'linkedin_url' => null,
                'is_leader' => true,
                'sort_order' => 1,
            ],
            [
                'department_id' => $departments['leadership'] ?? null,
                'name' => 'Narzullo Turdiev',
                'position' => [
                    'en' => 'Deputy Director',
                    'ru' => 'Заместитель директора',
                    'uz' => 'Direktor oʻrinbosari',
                ],
                'photo' => $this->storeImage('leader-turdiev.jpg', 'team'),
                'linkedin_url' => null,
                'is_leader' => true,
                'sort_order' => 2,
            ],
            [
                'department_id' => $departments['leadership'] ?? null,
                'name' => 'Khabibulloh Malikov',
                'position' => [
                    'en' => 'Director of the Turkish office, Cargomost',
                    'ru' => 'Директор турецкого офиса Cargomost',
                    'uz' => 'Cargomost Turkiya ofisi direktori',
                ],
                'photo' => $this->storeImage('leader-malikov.jpg', 'team'),
                'linkedin_url' => null,
                'is_leader' => true,
                'sort_order' => 3,
            ],
            [
                'department_id' => $departments['leadership'] ?? null,
                'name' => 'Alisher Zhurakulov',
                'position' => [
                    'en' => 'Head of the Transport Department',
                    'ru' => 'Руководитель транспортного отдела',
                    'uz' => 'Transport boʻlimi rahbari',
                ],
                'photo' => $this->storeImage('leader-zhurakulov.jpg', 'team'),
                'linkedin_url' => null,
                'is_leader' => true,
                'sort_order' => 4,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function vacancies(): array
    {
        $departments = Department::query()->pluck('id', 'slug');

        return [
            [
                'department_id' => $departments['sales'] ?? null,
                'title' => [
                    'en' => 'Sales Manager',
                    'ru' => 'Менеджер по продажам',
                    'uz' => 'Savdo menejeri',
                ],
                'description' => [
                    'en' => 'Find and grow B2B clients, prepare commercial offers and manage deals from first call to first shipment.',
                    'ru' => 'Находить и развивать B2B-клиентов, готовить коммерческие предложения и вести сделки от первого звонка до первой перевозки.',
                    'uz' => 'B2B mijozlarni topish va rivojlantirish, tijorat takliflarini tayyorlash hamda bitimlarni birinchi qoʻngʻiroqdan birinchi yukgacha olib borish.',
                ],
                'location' => [
                    'en' => 'Tashkent',
                    'ru' => 'Ташкент',
                    'uz' => 'Toshkent',
                ],
                'employment_type' => [
                    'en' => 'Full-time',
                    'ru' => 'Полная занятость',
                    'uz' => 'Toʻliq stavka',
                ],
                'apply_url' => 'https://hh.uz/',
                'sort_order' => 0,
            ],
            [
                'department_id' => $departments['logistics'] ?? null,
                'title' => [
                    'en' => 'International Logistics Specialist',
                    'ru' => 'Специалист по международной логистике',
                    'uz' => 'Xalqaro logistika mutaxassisi',
                ],
                'description' => [
                    'en' => 'Plan multimodal routes, coordinate carriers and keep clients updated at every stage of delivery.',
                    'ru' => 'Планировать мультимодальные маршруты, координировать перевозчиков и держать клиентов в курсе на каждом этапе доставки.',
                    'uz' => 'Multimodal yoʻnalishlarni rejalashtirish, tashuvchilarni muvofiqlashtirish va mijozlarni yetkazishning har bir bosqichidan xabardor qilish.',
                ],
                'location' => [
                    'en' => 'Tashkent',
                    'ru' => 'Ташкент',
                    'uz' => 'Toshkent',
                ],
                'employment_type' => [
                    'en' => 'Full-time',
                    'ru' => 'Полная занятость',
                    'uz' => 'Toʻliq stavka',
                ],
                'apply_url' => 'https://hh.uz/',
                'sort_order' => 1,
            ],
            [
                'department_id' => $departments['it'] ?? null,
                'title' => [
                    'en' => 'Frontend Developer',
                    'ru' => 'Frontend-разработчик',
                    'uz' => 'Frontend dasturchi',
                ],
                'description' => [
                    'en' => 'Develop the company website and internal digital services together with the development team.',
                    'ru' => 'Развивать сайт компании и внутренние цифровые сервисы вместе с командой разработки.',
                    'uz' => 'Dasturchilar jamoasi bilan birga kompaniya sayti va ichki raqamli xizmatlarini rivojlantirish.',
                ],
                'location' => [
                    'en' => 'Tashkent / Hybrid',
                    'ru' => 'Ташкент / гибрид',
                    'uz' => 'Toshkent / gibrid',
                ],
                'employment_type' => [
                    'en' => 'Full-time',
                    'ru' => 'Полная занятость',
                    'uz' => 'Toʻliq stavka',
                ],
                'apply_url' => 'https://hh.uz/',
                'sort_order' => 2,
            ],
            [
                'department_id' => $departments['operations'] ?? null,
                'title' => [
                    'en' => 'Documentation Specialist',
                    'ru' => 'Специалист по документации',
                    'uz' => 'Hujjatlar boʻyicha mutaxassis',
                ],
                'description' => [
                    'en' => 'Prepare CMR, TIR, invoices and customs documents and make sure every shipment crosses borders smoothly.',
                    'ru' => 'Готовить CMR, TIR, инвойсы и таможенные документы и следить, чтобы каждый груз проходил границы без задержек.',
                    'uz' => 'CMR, TIR, invoyslar va bojxona hujjatlarini tayyorlash hamda har bir yuk chegaradan muammosiz oʻtishini taʼminlash.',
                ],
                'location' => [
                    'en' => 'Tashkent',
                    'ru' => 'Ташкент',
                    'uz' => 'Toshkent',
                ],
                'employment_type' => [
                    'en' => 'Full-time',
                    'ru' => 'Полная занятость',
                    'uz' => 'Toʻliq stavka',
                ],
                'apply_url' => 'https://hh.uz/',
                'sort_order' => 3,
            ],
            [
                'department_id' => $departments['finance'] ?? null,
                'title' => [
                    'en' => 'Financial Analyst',
                    'ru' => 'Финансовый аналитик',
                    'uz' => 'Moliyaviy tahlilchi',
                ],
                'description' => [
                    'en' => 'Build reports and forecasts, analyse route profitability and support budgeting across offices.',
                    'ru' => 'Готовить отчёты и прогнозы, анализировать доходность маршрутов и помогать с бюджетированием офисов.',
                    'uz' => 'Hisobot va prognozlar tuzish, yoʻnalishlar rentabelligini tahlil qilish va ofislar byudjetini rejalashtirishda yordam berish.',
                ],
                'location' => [
                    'en' => 'Tashkent',
                    'ru' => 'Ташкент',
                    'uz' => 'Toshkent',
                ],
                'employment_type' => [
                    'en' => 'Full-time',
                    'ru' => 'Полная занятость',
                    'uz' => 'Toʻliq stavka',
                ],
                'apply_url' => 'https://hh.uz/',
                'sort_order' => 4,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function certificates(): array
    {
        return [
            [
                'title' => [
                    'en' => 'Licence for international cargo transport',
                    'ru' => 'Лицензия на международные перевозки грузов',
                    'uz' => 'Xalqaro yuk tashish litsenziyasi',
                ],
                'description' => [
                    'en' => 'Licence of the Ministry of Transport of Uzbekistan for international road haulage',
                    'ru' => 'Лицензия Министерства транспорта Республики Узбекистан на международные автоперевозки грузов',
                    'uz' => 'Oʻzbekiston Respublikasi Transport vazirligining xalqaro avtomobil yuk tashish litsenziyasi',
                ],
                'issuer' => 'Ministry of Transport of Uzbekistan',
                'image' => $this->storeImage('licence-international-haulage.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 0,
            ],
            [
                'title' => [
                    'en' => 'Certificate of conformity',
                    'ru' => 'Сертификат соответствия',
                    'uz' => 'Muvofiqlik sertifikati',
                ],
                'description' => [
                    'en' => 'Our freight forwarding services meet national requirements',
                    'ru' => 'Транспортно-экспедиторские услуги соответствуют национальным требованиям',
                    'uz' => 'Transport-ekspeditorlik xizmatlarimiz milliy talablarga mos keladi',
                ],
                'issuer' => 'UzTest',
                'image' => $this->storeImage('certificate-of-conformity.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 1,
            ],
            [
                'title' => [
                    'en' => 'Certificate of state registration',
                    'ru' => 'Свидетельство о государственной регистрации',
                    'uz' => 'Davlat roʻyxatidan oʻtganlik guvohnomasi',
                ],
                'description' => [
                    'en' => 'Eastline General Services Group LLC was registered on 25 December 2013',
                    'ru' => 'ООО «Eastline General Services Group» зарегистрировано 25 декабря 2013 года',
                    'uz' => '«Eastline General Services Group» MChJ 2013-yil 25-dekabrda roʻyxatdan oʻtgan',
                ],
                'issuer' => 'Tashkent Public Services Centre',
                'image' => $this->storeImage('state-registration.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 2,
            ],
            [
                'title' => [
                    'en' => 'IRU Academy CPC diploma',
                    'ru' => 'Диплом IRU Academy (CPC)',
                    'uz' => 'IRU Academy CPC diplomi',
                ],
                'description' => [
                    'en' => 'Professional competence of a manager for national and international road haulage',
                    'ru' => 'Профессиональная компетентность менеджера по национальным и международным автоперевозкам',
                    'uz' => 'Milliy va xalqaro avtomobil tashishlari menejerining kasbiy malakasi',
                ],
                'issuer' => 'IRU Academy',
                'image' => $this->storeImage('iru-academy-cpc-diploma.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 3,
            ],
            [
                'title' => [
                    'en' => 'BILIMINTERTRANS certificate',
                    'ru' => 'Сертификат BILIMINTERTRANS',
                    'uz' => 'BILIMINTERTRANS sertifikati',
                ],
                'description' => [
                    'en' => 'Training of managers for national and international road freight',
                    'ru' => 'Обучение менеджеров по национальным и международным автоперевозкам грузов',
                    'uz' => 'Milliy va xalqaro avtomobil yuk tashishlari menejerlarini oʻqitish',
                ],
                'issuer' => 'BILIMINTERTRANS',
                'image' => $this->storeImage('bilimintertrans-certificate.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 4,
            ],
            [
                'title' => [
                    'en' => 'BBU Academy certificate',
                    'ru' => 'Сертификат BBU Academy',
                    'uz' => 'BBU Academy sertifikati',
                ],
                'description' => [
                    'en' => 'Customs clearance specialist training at the Association of Customs Brokers',
                    'ru' => 'Подготовка специалистов по таможенному оформлению при Ассоциации таможенных брокеров',
                    'uz' => 'Bojxona brokerlari uyushmasi qoshida bojxona rasmiylashtiruvi mutaxassislarini tayyorlash',
                ],
                'issuer' => 'BBU Academy',
                'image' => $this->storeImage('bbu-academy-certificate.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 5,
            ],
            [
                'title' => [
                    'en' => 'Rail freight certificate',
                    'ru' => 'Сертификат по железнодорожным перевозкам',
                    'uz' => 'Temir yoʻl tashishlari sertifikati',
                ],
                'description' => [
                    'en' => 'Training programme “Rail freight transport”',
                    'ru' => 'Программа «Грузоперевозки железнодорожным транспортом»',
                    'uz' => '«Temir yoʻl transportida yuk tashish» dasturi',
                ],
                'issuer' => 'Export and Logistics Academy',
                'image' => $this->storeImage('rail-freight-certificate.jpg', 'certificates'),
                'file' => null,
                'sort_order' => 6,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function offices(): array
    {
        return [
            [
                'city' => [
                    'en' => 'Tashkent',
                    'ru' => 'Ташкент',
                    'uz' => 'Toshkent',
                ],
                'address' => [
                    'en' => 'Nest One business centre, block E, 5th floor, Shaykhantakhur district, Tashkent, Uzbekistan',
                    'ru' => 'Б/Ц Nest One, блок E, 5 этаж, Шайхантаурский район, Ташкент, Узбекистан',
                    'uz' => 'Nest One biznes markazi, E blok, 5-qavat, Shayxontohur tumani, Toshkent, Oʻzbekiston',
                ],
                'phone' => '+998 71 200 08 06',
                'email' => 'info@egsgroup.uz',
                'working_hours' => [
                    'en' => 'Mon–Sat, 09:00–18:00',
                    'ru' => 'Пн–Сб, 09:00–18:00',
                    'uz' => 'Du–Sh, 09:00–18:00',
                ],
                'latitude' => 41.316,
                'longitude' => 69.2468,
                'is_head_office' => true,
                'sort_order' => 0,
            ],
            [
                'city' => [
                    'en' => 'Istanbul',
                    'ru' => 'Стамбул',
                    'uz' => 'Istanbul',
                ],
                'address' => [
                    'en' => 'Cevizli Mah., Zuhal Cad., Ritim İstanbul, block A6, No. 53, Maltepe, 34846 Istanbul, Turkey',
                    'ru' => 'Cevizli Mah., Zuhal Cad., Ritim İstanbul, блок A6, № 53, Малтепе, 34846 Стамбул, Турция',
                    'uz' => 'Cevizli Mah., Zuhal Cad., Ritim İstanbul, A6 blok, 53-uy, Maltepe, 34846 Istanbul, Turkiya',
                ],
                'phone' => '+90 551 206 77 77',
                'email' => 'habibulloh@cargomost.com',
                'working_hours' => [
                    'en' => 'Mon–Fri, 09:00–18:00',
                    'ru' => 'Пн–Пт, 09:00–18:00',
                    'uz' => 'Du–Ju, 09:00–18:00',
                ],
                'latitude' => 40.9135,
                'longitude' => 29.16,
                'is_head_office' => false,
                'sort_order' => 1,
            ],
            [
                'city' => [
                    'en' => 'Moscow',
                    'ru' => 'Москва',
                    'uz' => 'Moskva',
                ],
                'address' => [
                    'en' => '47 Ulyanovskaya St., office 8, Mytishchi, Moscow Region, 141001, Russia',
                    'ru' => 'ул. Ульяновская, 47, офис 8, Мытищи, Московская область, 141001, Россия',
                    'uz' => 'Ulyanovskaya koʻchasi, 47, 8-ofis, Mitishchi, Moskva viloyati, 141001, Rossiya',
                ],
                'phone' => '+7 915 183-60-61',
                'email' => 'info@logeel.ru',
                'working_hours' => [
                    'en' => 'Mon–Fri, 09:00–18:00',
                    'ru' => 'Пн–Пт, 09:00–18:00',
                    'uz' => 'Du–Ju, 09:00–18:00',
                ],
                'latitude' => 55.917,
                'longitude' => 37.738,
                'is_head_office' => false,
                'sort_order' => 2,
            ],
            [
                'city' => [
                    'en' => 'Vilnius',
                    'ru' => 'Вильнюс',
                    'uz' => 'Vilnyus',
                ],
                'address' => [
                    'en' => 'Ugniagesių g. 14, LT-02244 Vilnius, Lithuania',
                    'ru' => 'ул. Угнягясю, 14, LT-02244 Вильнюс, Литва',
                    'uz' => 'Ugniagesių koʻchasi, 14, LT-02244 Vilnyus, Litva',
                ],
                'phone' => '+370 637 89767',
                'email' => 'info@westlinegs.com',
                'working_hours' => [
                    'en' => 'Mon–Fri, 09:00–18:00',
                    'ru' => 'Пн–Пт, 09:00–18:00',
                    'uz' => 'Du–Ju, 09:00–18:00',
                ],
                'latitude' => 54.647,
                'longitude' => 25.219,
                'is_head_office' => false,
                'sort_order' => 3,
            ],
            [
                'city' => [
                    'en' => 'Seoul',
                    'ru' => 'Сеул',
                    'uz' => 'Seul',
                ],
                'address' => [
                    'en' => '7 Sinchon-ro 33an-gil, 2nd floor, Seodaemun-gu, Seoul, Republic of Korea',
                    'ru' => 'Синчхон-ро 33-ан-гиль, 7, 2 этаж, Содэмун-гу, Сеул, Республика Корея',
                    'uz' => 'Sinchon-ro 33an-gil, 7, 2-qavat, Sodemun-gu, Seul, Koreya Respublikasi',
                ],
                'phone' => '+82 10-5723-8080',
                'email' => 'info@koryeogs.com',
                'working_hours' => [
                    'en' => 'Mon–Fri, 09:00–18:00',
                    'ru' => 'Пн–Пт, 09:00–18:00',
                    'uz' => 'Du–Ju, 09:00–18:00',
                ],
                'latitude' => 37.559,
                'longitude' => 126.942,
                'is_head_office' => false,
                'sort_order' => 4,
            ],
        ];
    }
}
