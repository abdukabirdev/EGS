<?php

namespace App\Filament\Pages;

use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts of the "About us" page; its figures, logos, leaders and questions are separate lists.
 */
class ManageAboutPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'О компании';

    protected static ?string $title = 'Страница «О компании»';

    public static function groups(): array
    {
        return ['about_page', 'facts_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('sections')
                    ->persistTabInQueryString()
                    ->tabs($this->reviewTabs([
                        Tab::make('Заголовок')
                            ->schema($this->pageHeaderFields('about_page')),
                        Tab::make('Кто мы')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    Textarea::make("about_page.story_heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2)
                                        ->required($isRequired),
                                    Textarea::make("about_page.story_text.{$locale}")
                                        ->label('Текст')
                                        ->rows(3),
                                ], 'story'),
                                $this->itemsRepeater('about_page.story_points', 'Пункты с галочками', fn (): array => [
                                    $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("text.{$locale}")
                                        ->label('Текст')
                                        ->required($isRequired)
                                        ->maxLength(120)),
                                ], 'text'),
                                Section::make('Видео')
                                    ->description('Кнопка воспроизведения появляется, когда указана ссылка на YouTube; видео загружается только по нажатию.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('about_page.video_url')
                                            ->label('Ссылка на видео (YouTube)')
                                            ->url()
                                            ->columnSpanFull(),
                                        $this->imageUpload('about_page.video_poster', 'Обложка видео')
                                            ->columnSpanFull(),
                                        TextInput::make('about_page.video_duration')
                                            ->label('Длительность')
                                            ->placeholder('02:14')
                                            ->maxLength(10),
                                        TranslatableTabs::make(fn (string $locale): array => [
                                            TextInput::make("about_page.video_caption.{$locale}")
                                                ->label('Подпись')
                                                ->placeholder('EGS Group · Corporate film'),
                                            TextInput::make("about_page.video_title.{$locale}")
                                                ->label('Название')
                                                ->placeholder('Our story in two minutes'),
                                        ], 'video'),
                                    ]),
                            ]),
                        Tab::make('Цифры')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("about_page.numbers_heading.{$locale}")
                                        ->label('Заголовок')
                                        ->helperText('Сами цифры редактируются в разделе «Главная страница → Показатели».')
                                        ->rows(2),
                                    Textarea::make("about_page.numbers_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                ], 'numbers'),
                            ]),
                        Tab::make('История')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("about_page.milestones_heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2),
                                    Textarea::make("about_page.milestones_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                ], 'milestones'),
                                $this->itemsRepeater('about_page.milestones', 'Этапы (последний выделяется цветом)', fn (): array => [
                                    TextInput::make('year')
                                        ->label('Год')
                                        ->required()
                                        ->maxLength(10),
                                    $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("title.{$locale}")
                                        ->label('Событие')
                                        ->required($isRequired)
                                        ->maxLength(80)),
                                    $this->languages(fn (string $locale): Textarea => Textarea::make("text.{$locale}")
                                        ->label('Описание')
                                        ->rows(2)
                                        ->maxLength(200)),
                                ], 'year'),
                            ]),
                        Tab::make('Миссия')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("about_page.mission_quote.{$locale}")
                                        ->label('Цитата (белая часть)')
                                        ->rows(2),
                                    Textarea::make("about_page.mission_quote_muted.{$locale}")
                                        ->label('Цитата (серая часть)')
                                        ->rows(3),
                                    TextInput::make("about_page.mission_author.{$locale}")
                                        ->label('Подпись')
                                        ->placeholder('Leadership team'),
                                    TextInput::make("about_page.mission_author_note.{$locale}")
                                        ->label('Подпись (вторая строка)')
                                        ->placeholder('EGS Group'),
                                ], 'mission'),
                                $this->itemsRepeater('about_page.values', 'Ценности', fn (): array => [
                                    $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("title.{$locale}")
                                        ->label('Название')
                                        ->required($isRequired)
                                        ->maxLength(60)),
                                    $this->languages(fn (string $locale): Textarea => Textarea::make("text.{$locale}")
                                        ->label('Текст')
                                        ->rows(2)
                                        ->maxLength(200)),
                                ]),
                            ]),
                        Tab::make('Руководство и FAQ')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("about_page.leadership_heading.{$locale}")
                                        ->label('Заголовок блока «Руководство»')
                                        ->helperText('Руководители — это сотрудники с отметкой «Руководство» в разделе «Команда и карьера → Сотрудники».')
                                        ->rows(2),
                                    Textarea::make("about_page.leadership_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                    Textarea::make("about_page.faq_heading.{$locale}")
                                        ->label('Заголовок блока FAQ')
                                        ->rows(2),
                                    Textarea::make("about_page.faq_text.{$locale}")
                                        ->label('Текст под заголовком FAQ')
                                        ->rows(2),
                                ], 'leadership'),
                            ]),
                        Tab::make('Факты и реквизиты')
                            ->schema([
                                Section::make()
                                    ->description('Отдельная страница /about/facts для поисковиков, ИИ-ассистентов и партнёров. Реквизиты (юрназвание, год, ИНН, ОКЭД, лицензия брокера) берутся из «Контент сайта → SEO и аналитика», адрес, телефон и почта — из контактов, офисы, цифры, услуги и направления — из своих разделов. Пустые строки на сайте не показываются.')
                                    ->schema($this->pageHeaderFields('facts_page', isTitleRequired: false)),
                            ]),
                    ])),
            ]);
    }
}
