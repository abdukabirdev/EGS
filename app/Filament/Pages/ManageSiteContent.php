<?php

namespace App\Filament\Pages;

use App\Enums\BrandLogoStyle;
use App\Enums\ButtonStyle;
use App\Enums\HeroStyle;
use App\Filament\Support\SeoFields;
use App\Filament\Support\TranslatableTabs;
use App\Models\Setting;
use App\Support\StructuredData;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts and images of the home page blocks, the site-wide footer, menu and contact details, and the look of the buttons, the home page's first screen and the trusted brands' logos.
 */
class ManageSiteContent extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Главная и контакты';

    protected static ?string $title = 'Главная страница, подвал и контакты';

    public static function groups(): array
    {
        return ['hero', 'about', 'services', 'advantages', 'news', 'quote', 'footer', 'company', 'contacts', 'seo', 'appearance', 'protection'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('sections')
                    ->persistTabInQueryString()
                    ->tabs($this->reviewTabs([
                        Tab::make('Первый экран')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("hero.title.{$locale}")
                                        ->label('Заголовок')
                                        ->required($isRequired),
                                    Textarea::make("hero.text.{$locale}")
                                        ->label('Текст')
                                        ->rows(3),
                                ], 'hero'),
                                $this->imageUpload('hero.image', 'Фоновое изображение')
                                    ->helperText('Если не загружено — используется изображение Земли из макета. Пока грузится видео, показывается это изображение.'),
                                FileUpload::make('hero.video')
                                    ->label('Фоновое видео')
                                    ->helperText('MP4 или WebM до 20 МБ, зациклено. Запускается без звука, звук включается касанием экрана или кнопкой. На телефонах с режимом «уменьшить движение» показывается изображение.')
                                    ->acceptedFileTypes(['video/mp4', 'video/webm'])
                                    ->disk('public')
                                    ->directory('site')
                                    ->maxSize(20480),
                                SeoFields::section('hero.', 'hero-seo')
                                    ->heading('SEO главной страницы: заголовок и описание в Google, Яндексе и ответах ИИ'),
                            ]),
                        Tab::make('О компании')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    Textarea::make("about.heading.{$locale}")
                                        ->label('Заголовок (тёмная часть)')
                                        ->rows(2)
                                        ->required($isRequired),
                                    Textarea::make("about.heading_muted.{$locale}")
                                        ->label('Заголовок (серая часть)')
                                        ->rows(2),
                                    Textarea::make("about.body.{$locale}")
                                        ->label('Текст')
                                        ->helperText('Пустая строка между абзацами разделяет их.')
                                        ->rows(6),
                                ], 'about'),
                                $this->imageUpload('about.image', 'Фото'),
                            ]),
                        Tab::make('Услуги')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    Textarea::make("services.heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2)
                                        ->required($isRequired),
                                    Textarea::make("services.intro_left.{$locale}")
                                        ->label('Текст (левая колонка)')
                                        ->rows(3),
                                    Textarea::make("services.intro_right.{$locale}")
                                        ->label('Текст (правая колонка)')
                                        ->rows(3),
                                ], 'services'),
                            ]),
                        Tab::make('Блоки и заголовки')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("advantages.heading.{$locale}")
                                        ->label('Заголовок «Why EGS»')
                                        ->required($isRequired),
                                    TextInput::make("news.heading.{$locale}")
                                        ->label('Заголовок «News & insights»')
                                        ->required($isRequired),
                                ], 'headings'),
                            ]),
                        Tab::make('Заявка')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    Textarea::make("quote.heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2)
                                        ->required($isRequired),
                                    Textarea::make("quote.text.{$locale}")
                                        ->label('Текст')
                                        ->rows(3),
                                ], 'quote'),
                                $this->imageUpload('quote.image', 'Фото'),
                            ]),
                        Tab::make('Подвал')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("footer.heading.{$locale}")
                                        ->label('Заголовок')
                                        ->required($isRequired),
                                    Textarea::make("footer.text.{$locale}")
                                        ->label('Текст')
                                        ->rows(3),
                                ], 'footer'),
                            ]),
                        Tab::make('Офис')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("company.tagline.{$locale}")
                                        ->label('Чем занимается компания (подвал)')
                                        ->placeholder('International logistics & freight forwarding'),
                                    TextInput::make("company.address.{$locale}")
                                        ->label('Адрес головного офиса (подвал)'),
                                    TextInput::make("company.office_address.{$locale}")
                                        ->label('Адрес головного офиса (страница «Контакты»)'),
                                    TextInput::make("company.working_hours.{$locale}")
                                        ->label('Часы работы')
                                        ->placeholder('Mon–Sat, 09:00–18:00'),
                                    TextInput::make("company.telegram_note.{$locale}")
                                        ->label('Подпись под кнопкой Telegram')
                                        ->placeholder('Usually replies within 15 minutes during working hours'),
                                ], 'company'),
                            ]),
                        Tab::make('Контакты')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('contacts.email')
                                            ->label('Email')
                                            ->email(),
                                        TextInput::make('contacts.phone')
                                            ->label('Телефон')
                                            ->tel(),
                                        TextInput::make('contacts.office_phone')
                                            ->label('Телефон головного офиса («Контакты», расчёт)')
                                            ->tel(),
                                        TextInput::make('contacts.office_email')
                                            ->label('Email головного офиса («Контакты»)')
                                            ->email(),
                                        TextInput::make('contacts.sales_email')
                                            ->label('Email для бизнеса (подвал)')
                                            ->email(),
                                        TextInput::make('contacts.careers_email')
                                            ->label('Email для соискателей (подвал)')
                                            ->email(),
                                        TextInput::make('contacts.account_url')
                                            ->label('Ссылка на личный кабинет («Track Shipment»)')
                                            ->url(),
                                        TextInput::make('contacts.vacancies_url')
                                            ->label('Сайт вакансий (меню, подвал, страница «Вакансии»)')
                                            ->placeholder(Setting::DEFAULT_VACANCIES_URL)
                                            ->helperText('Если оставить пустым, ссылка ведёт на '.Setting::DEFAULT_VACANCIES_URL)
                                            ->url(),
                                        TextInput::make('contacts.linkedin')
                                            ->label('LinkedIn')
                                            ->url(),
                                        TextInput::make('contacts.twitter')
                                            ->label('Twitter / X')
                                            ->url(),
                                        TextInput::make('contacts.facebook')
                                            ->label('Facebook')
                                            ->url(),
                                        TextInput::make('contacts.instagram')
                                            ->label('Instagram')
                                            ->url(),
                                        TextInput::make('contacts.telegram')
                                            ->label('Telegram (написать менеджеру)')
                                            ->url(),
                                        TextInput::make('contacts.telegram_channel')
                                            ->label('Telegram-канал (подписка на странице новостей)')
                                            ->url(),
                                    ]),
                            ]),
                        Tab::make('SEO и аналитика')
                            ->schema([
                                Section::make('Факты о компании для поисковиков и ИИ')
                                    ->description('Попадают в структурированные данные (schema.org) на каждой странице. Должны совпадать с реестром, Google-профилем и каталогами (Golden Pages, JCtrans, 2GIS).')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo.legal_name')
                                            ->label('Юридическое название')
                                            ->placeholder(StructuredData::COMPANY_DEFAULTS['legal_name']),
                                        TextInput::make('seo.founding_year')
                                            ->label('Год основания')
                                            ->placeholder(StructuredData::COMPANY_DEFAULTS['founding_year'])
                                            ->regex('/^\d{4}$/'),
                                        TextInput::make('seo.tax_id')
                                            ->label('ИНН')
                                            ->maxLength(20),
                                        TextInput::make('seo.activity_code')
                                            ->label('ОКЭД (основной вид деятельности)')
                                            ->placeholder('52.29')
                                            ->maxLength(100),
                                        TextInput::make('seo.customs_broker_license')
                                            ->label('Лицензия таможенного брокера')
                                            ->helperText('Номер и дата, как в документе.')
                                            ->maxLength(150),
                                        Textarea::make('seo.alternate_names')
                                            ->label('Другие названия')
                                            ->helperText('По одному в строке, например «Истлайн», «EGS Logistics».')
                                            ->rows(2),
                                        Textarea::make('seo.same_as')
                                            ->label('Профили компании на других сайтах')
                                            ->helperText('Ссылки по одной в строке: Google-профиль, Яндекс Карты, 2GIS, Golden Pages, JCtrans. Соцсети из вкладки «Контакты» добавляются сами.')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Аналитика и подтверждение сайта')
                                    ->description('Счётчики подключаются, как только указан номер. Отправка любой из трёх форм сайта считается целью: событие generate_lead в Google Analytics и цели lead_contact, lead_quick_quote, lead_quote_request в Яндекс Метрике.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('seo.ga4_id')
                                            ->label('Google Analytics 4 (идентификатор потока)')
                                            ->placeholder('G-XXXXXXXXXX')
                                            ->regex('/^G-[A-Z0-9]+$/'),
                                        TextInput::make('seo.yandex_metrika_id')
                                            ->label('Номер счётчика Яндекс Метрики')
                                            ->placeholder('12345678')
                                            ->regex('/^\d+$/'),
                                        TextInput::make('seo.google_site_verification')
                                            ->label('Код подтверждения Google Search Console')
                                            ->helperText('Значение content из meta-тега google-site-verification.'),
                                        TextInput::make('seo.yandex_verification')
                                            ->label('Код подтверждения Яндекс Вебмастера')
                                            ->helperText('Значение content из meta-тега yandex-verification.'),
                                    ]),
                            ]),
                        Tab::make('Оформление')
                            ->schema([
                                Radio::make('appearance.button_style')
                                    ->label('Стиль кнопок')
                                    ->helperText('Меняет все кнопки сайта сразу: «Рассчитать стоимость», кнопки форм, Telegram и другие.')
                                    ->options(ButtonStyle::class)
                                    ->formatStateUsing(fn (ButtonStyle|string|null $state): ButtonStyle => $state instanceof ButtonStyle ? $state : (ButtonStyle::tryFrom((string) $state) ?? ButtonStyle::Tactical))
                                    ->required(),
                                Radio::make('appearance.hero_style')
                                    ->label('Первый экран главной')
                                    ->helperText('Если анимация не подойдёт, верните «Глобус». Видео и фото Земли загружаются на вкладке «Первый экран»; тексты и логотип общие для всех вариантов.')
                                    ->options(HeroStyle::class)
                                    ->formatStateUsing(fn (HeroStyle|string|null $state): HeroStyle => $state instanceof HeroStyle ? $state : (HeroStyle::tryFrom((string) $state) ?? HeroStyle::Film))
                                    ->required(),
                                Radio::make('appearance.brand_logo_style')
                                    ->label('Логотипы «Нам доверяют»')
                                    ->helperText('Лента логотипов на главной и на странице «О компании». Сами логотипы загружаются в разделе «Бренды».')
                                    ->options(BrandLogoStyle::class)
                                    ->formatStateUsing(fn (BrandLogoStyle|string|null $state): BrandLogoStyle => $state instanceof BrandLogoStyle ? $state : (BrandLogoStyle::tryFrom((string) $state) ?? BrandLogoStyle::Colour))
                                    ->required(),
                            ]),
                        Tab::make('Защита форм')
                            ->schema([
                                Toggle::make('protection.captcha_disabled')
                                    ->label('Отключить капчу «Я не робот» (Cloudflare Turnstile)')
                                    ->helperText('Включите, если сайт открыт на домене, который не добавлен в Cloudflare Turnstile (тестовый адрес, ngrok): там капча не загружается и формы нельзя отправить. Скрытое поле-ловушка и ограничение частоты отправок работают всегда. Капча также требует ключей TURNSTILE_SITE_KEY и TURNSTILE_SECRET_KEY в .env.'),
                            ]),
                    ])),
            ]);
    }
}
