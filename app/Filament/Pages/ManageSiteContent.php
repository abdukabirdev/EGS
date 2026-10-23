<?php

namespace App\Filament\Pages;

use App\Filament\Support\TranslatableTabs;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Edits the site-wide texts and images of the home page blocks, stored as groups in the `settings` table.
 *
 * @property-read Schema $form
 */
class ManageSiteContent extends Page
{
    /**
     * The settings groups edited on this page.
     *
     * @var list<string>
     */
    public const array GROUPS = ['hero', 'about', 'services', 'advantages', 'news', 'quote', 'footer', 'company', 'contacts'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Главная страница';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Тексты и контакты';

    protected static ?string $title = 'Тексты и контакты';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(collect(self::GROUPS)
            ->mapWithKeys(fn (string $group): array => [$group => Setting::group($group)])
            ->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('sections')
                    ->persistTabInQueryString()
                    ->tabs([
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
                        Tab::make('Меню')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("company.tagline.{$locale}")
                                        ->label('Чем занимается компания')
                                        ->placeholder('International logistics & freight forwarding'),
                                    TextInput::make("company.address.{$locale}")
                                        ->label('Адрес головного офиса'),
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
                                            ->label('Телефон головного офиса (меню)')
                                            ->tel(),
                                        TextInput::make('contacts.sales_email')
                                            ->label('Email для бизнеса (меню)')
                                            ->email(),
                                        TextInput::make('contacts.careers_email')
                                            ->label('Email для соискателей (меню)')
                                            ->email(),
                                        TextInput::make('contacts.account_url')
                                            ->label('Ссылка на личный кабинет (меню)')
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
                                            ->label('Telegram')
                                            ->url(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getFormContentComponent(),
            ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label('Сохранить')
                        ->submit('save')
                        ->keyBindings(['mod+s']),
                ])->sticky(),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            foreach (self::GROUPS as $group) {
                Setting::query()->updateOrCreate(['key' => $group], ['value' => $data[$group] ?? []]);
            }
        });

        Notification::make()
            ->success()
            ->title('Сохранено')
            ->send();
    }

    protected function imageUpload(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory('site')
            ->maxSize(5120);
    }
}
