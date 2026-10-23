<?php

namespace Database\Seeders;

use App\Enums\AdvantageIcon;
use App\Enums\StatisticIcon;
use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Fills the home page with the content from the approved design (EN) and its RU / UZ translations.
 *
 * Safe to run again: settings only receive the keys they are missing, and each list
 * (statistics, solutions, ...) is seeded only while its table is still empty,
 * so content edited in the admin panel is never overwritten or duplicated.
 */
class HomePageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings();

        $lists = [
            Statistic::class => $this->seedStatistics(...),
            Solution::class => $this->seedSolutions(...),
            Brand::class => $this->seedBrands(...),
            Advantage::class => $this->seedAdvantages(...),
            Testimonial::class => $this->seedTestimonials(...),
            Post::class => $this->seedPosts(...),
        ];

        foreach ($lists as $model => $seed) {
            if (! $model::query()->exists()) {
                $seed();
            }
        }
    }

    protected function seedSettings(): void
    {
        $groups = [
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
            ],
            'contacts' => [
                'email' => 'hello@egsgroup.com',
                'phone' => '+45 121 231 289',
                'office_phone' => '+998 00 000 00 00',
                'sales_email' => 'sales@egsgroup.example',
                'careers_email' => 'hr@egsgroup.example',
                'account_url' => null,
                'linkedin' => 'https://www.linkedin.com/',
                'twitter' => 'https://x.com/',
                'facebook' => 'https://www.facebook.com/',
                'instagram' => 'https://www.instagram.com/',
                'telegram' => 'https://t.me/',
            ],
        ];

        foreach ($groups as $key => $defaults) {
            $setting = Setting::query()->firstOrNew(['key' => $key]);

            $setting->value = array_replace_recursive($defaults, $setting->value ?? []);
            $setting->save();
        }

        Cache::forget(Setting::CACHE_KEY);
    }

    protected function seedStatistics(): void
    {
        $statistics = [
            [['en' => 'Years moving cargo', 'ru' => 'Лет перевозим грузы', 'uz' => 'Yil yuk tashishda'], '12+', StatisticIcon::Cargo],
            [['en' => 'Clients Served', 'ru' => 'Довольных клиентов', 'uz' => 'Mijozlarga xizmat'], '640+', StatisticIcon::Clients],
            [['en' => 'Global Offices', 'ru' => 'Офисов по миру', 'uz' => 'Dunyo boʻylab ofislar'], '9+', StatisticIcon::Globe],
        ];

        foreach ($statistics as $index => [$label, $value, $icon]) {
            Statistic::query()->create([
                'label' => $label,
                'value' => $value,
                'icon' => $icon,
                'sort_order' => $index,
            ]);
        }
    }

    protected function seedSolutions(): void
    {
        $solutions = [
            [
                ['en' => 'Road Freight', 'ru' => 'Автоперевозки', 'uz' => 'Avtomobil tashuvi'],
                [
                    'en' => 'Flexible road transport across local and international routes, coordinated from pickup to final delivery.',
                    'ru' => 'Гибкие автомобильные перевозки по местным и международным маршрутам — от забора груза до финальной доставки.',
                    'uz' => 'Mahalliy va xalqaro yoʻnalishlarda moslashuvchan avtomobil tashuvi — yukni olishdan yakuniy yetkazishgacha.',
                ],
                'solution-road.jpg',
            ],
            [
                ['en' => 'Air Freight', 'ru' => 'Авиаперевозки', 'uz' => 'Havo tashuvi'],
                [
                    'en' => 'Fast air cargo for urgent and high-value shipments, with booking, handling and customs managed for you.',
                    'ru' => 'Быстрая авиадоставка срочных и ценных грузов: бронирование, обработку и таможню мы берём на себя.',
                    'uz' => 'Shoshilinch va qimmatbaho yuklar uchun tezkor havo tashuvi: bron qilish, ishlov berish va bojxonani oʻzimiz hal qilamiz.',
                ],
                'news-shipping.jpg',
            ],
            [
                ['en' => 'Ocean Freight', 'ru' => 'Морские перевозки', 'uz' => 'Dengiz tashuvi'],
                [
                    'en' => 'Cost-effective FCL and LCL sea freight through major ports, with door-to-door options.',
                    'ru' => 'Выгодные морские перевозки FCL и LCL через крупные порты, включая доставку «от двери до двери».',
                    'uz' => 'Yirik portlar orqali tejamkor FCL va LCL dengiz tashuvi, «eshikdan eshikkacha» variantlari bilan.',
                ],
                'news-central-asia.jpg',
            ],
            [
                ['en' => 'Rail Freight', 'ru' => 'Железнодорожные перевозки', 'uz' => 'Temir yoʻl tashuvi'],
                [
                    'en' => 'Reliable rail connections between Asia and Europe — a balance of speed and cost for heavy cargo.',
                    'ru' => 'Надёжное железнодорожное сообщение между Азией и Европой — баланс скорости и стоимости для тяжёлых грузов.',
                    'uz' => 'Osiyo va Yevropa oʻrtasida ishonchli temir yoʻl aloqasi — ogʻir yuklar uchun tezlik va narx muvozanati.',
                ],
                'news-trade-routes.jpg',
            ],
            [
                ['en' => 'Multimodal Logistics', 'ru' => 'Мультимодальная логистика', 'uz' => 'Multimodal logistika'],
                [
                    'en' => 'Combined road, rail, sea and air routes planned as one journey, with a single point of contact.',
                    'ru' => 'Комбинированные маршруты — авто, ж/д, море и авиа — как единая перевозка с одним контактным лицом.',
                    'uz' => 'Avtomobil, temir yoʻl, dengiz va havo yoʻnalishlari yagona tashuv sifatida, bitta masʼul shaxs bilan.',
                ],
                'quote-truck.jpg',
            ],
        ];

        foreach ($solutions as $index => [$title, $description, $image]) {
            Solution::query()->create([
                'title' => $title,
                'description' => $description,
                'image' => $this->storeImage($image, 'solutions'),
                'sort_order' => $index,
            ]);
        }
    }

    protected function seedBrands(): void
    {
        $brands = [
            'FRANCO' => 'brand-franco.png',
            'Superior Space' => 'brand-superior-space.png',
            'Strobe' => 'brand-strobe.png',
            'Sophia' => 'brand-sophia.png',
        ];

        foreach (array_keys($brands) as $index => $name) {
            Brand::query()->create([
                'name' => $name,
                'logo' => $this->storeImage($brands[$name], 'brands'),
                'sort_order' => $index,
            ]);
        }
    }

    protected function seedAdvantages(): void
    {
        $advantages = [
            [
                ['en' => 'International experience', 'ru' => 'Международный опыт', 'uz' => 'Xalqaro tajriba'],
                [
                    'en' => 'Years of cross-border logistics experience across complex international routes.',
                    'ru' => 'Многолетний опыт трансграничной логистики на сложных международных маршрутах.',
                    'uz' => 'Murakkab xalqaro yoʻnalishlarda koʻp yillik transchegaraviy logistika tajribasi.',
                ],
                AdvantageIcon::Route,
                'advantage-experience.jpg',
            ],
            [
                ['en' => 'Reliable partner network', 'ru' => 'Надёжная сеть партнёров', 'uz' => 'Ishonchli hamkorlar tarmogʻi'],
                [
                    'en' => 'Established relationships with carriers and agents across our operating markets.',
                    'ru' => 'Налаженные отношения с перевозчиками и агентами на всех наших рынках.',
                    'uz' => 'Faoliyat yuritadigan bozorlarimizdagi tashuvchilar va agentlar bilan mustahkam aloqalar.',
                ],
                AdvantageIcon::Partner,
                'advantage-partners.jpg',
            ],
            [
                ['en' => 'End-to-end coordination', 'ru' => 'Координация от и до', 'uz' => 'Boshidan oxirigacha muvofiqlashtirish'],
                [
                    'en' => 'Transport, documentation, customs and delivery managed as one connected process.',
                    'ru' => 'Перевозка, документы, таможня и доставка — как единый связанный процесс.',
                    'uz' => 'Tashish, hujjatlar, bojxona va yetkazib berish yagona bogʻlangan jarayon sifatida.',
                ],
                AdvantageIcon::Network,
                'advantage-coordination.jpg',
            ],
        ];

        foreach ($advantages as $index => [$title, $description, $icon, $image]) {
            Advantage::query()->create([
                'title' => $title,
                'description' => $description,
                'icon' => $icon,
                'image' => $this->storeImage($image, 'advantages'),
                'sort_order' => $index,
            ]);
        }
    }

    protected function seedTestimonials(): void
    {
        Testimonial::query()->create([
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
            'sort_order' => 0,
        ]);
    }

    protected function seedPosts(): void
    {
        $posts = [
            [
                'how-changing-trade-routes-are-reshaping-global-logistics',
                ['en' => 'How changing trade routes are reshaping global logistics', 'ru' => 'Как меняющиеся торговые маршруты перестраивают мировую логистику', 'uz' => 'Oʻzgarayotgan savdo yoʻllari global logistikani qanday oʻzgartirmoqda'],
                ['en' => 'Trade routes', 'ru' => 'Торговые маршруты', 'uz' => 'Savdo yoʻllari'],
                'news-trade-routes.jpg',
            ],
            [
                'road-rail-or-sea-choosing-the-right-route-for-your-cargo',
                ['en' => 'Road, rail or sea: choosing the right route for your cargo', 'ru' => 'Авто, ж/д или море: как выбрать маршрут для вашего груза', 'uz' => 'Avtomobil, temir yoʻl yoki dengiz: yukingiz uchun toʻgʻri yoʻnalishni tanlash'],
                ['en' => 'Shipping', 'ru' => 'Доставка', 'uz' => 'Yetkazib berish'],
                'news-shipping.jpg',
            ],
            [
                'why-central-asia-is-becoming-a-key-logistics-corridor',
                ['en' => 'Why Central Asia is becoming a key logistics corridor', 'ru' => 'Почему Центральная Азия становится ключевым логистическим коридором', 'uz' => 'Nega Markaziy Osiyo asosiy logistika yoʻlagiga aylanmoqda'],
                ['en' => 'Central Asia', 'ru' => 'Центральная Азия', 'uz' => 'Markaziy Osiyo'],
                'news-central-asia.jpg',
            ],
        ];

        foreach ($posts as $index => [$slug, $title, $category, $image]) {
            Post::query()->create([
                'slug' => $slug,
                'title' => $title,
                'category' => $category,
                'image' => $this->storeImage($image, 'posts'),
                'is_published' => true,
                'published_at' => now()->setDate(2026, 2, 20)->setTime(12, 0)->subMinutes($index),
            ]);
        }
    }

    /**
     * Copy a bundled design image to the public disk and return its path.
     */
    protected function storeImage(string $fileName, string $directory): string
    {
        $path = "{$directory}/{$fileName}";

        Storage::disk('public')->put($path, File::get(database_path("seeders/images/{$fileName}")));

        return $path;
    }
}
