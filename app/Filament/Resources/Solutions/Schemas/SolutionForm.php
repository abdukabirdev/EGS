<?php

namespace App\Filament\Resources\Solutions\Schemas;

use App\Enums\FeatureIcon;
use App\Filament\Support\ImageUpload;
use App\Filament\Support\SeoFields;
use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use App\Models\Solution;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SolutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Название и описания')
                    ->columnSpanFull()
                    ->schema([
                        TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                            TextInput::make("title.{$locale}")
                                ->label('Название')
                                ->placeholder('Road Freight')
                                ->required($isRequired)
                                ->maxLength(100)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (?string $state, Set $set, string $operation) use ($isRequired): void {
                                    if ($isRequired && $operation === 'create') {
                                        $set('slug', Str::slug((string) $state));
                                    }
                                }),
                            Textarea::make("description.{$locale}")
                                ->label('Описание на главной (слайдер услуг)')
                                ->rows(2)
                                ->maxLength(500),
                            Textarea::make("summary.{$locale}")
                                ->label('Описание в каталоге услуг')
                                ->rows(2)
                                ->maxLength(300),
                            Textarea::make("intro.{$locale}")
                                ->label('Подзаголовок страницы услуги')
                                ->rows(2)
                                ->maxLength(300),
                            Grid::make(2)->schema([
                                TextInput::make("transit_time.{$locale}")
                                    ->label('Срок доставки')
                                    ->placeholder('5–14 days')
                                    ->maxLength(40),
                                TextInput::make("best_for.{$locale}")
                                    ->label('Лучше всего для')
                                    ->placeholder('Regular B2B supplies')
                                    ->maxLength(80),
                            ]),
                        ], 'main'),
                    ]),
                Section::make('Страница услуги')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        TranslatableTabs::make(fn (string $locale): array => [
                            Textarea::make("overview_heading.{$locale}")
                                ->label('Заголовок блока «Service overview»')
                                ->rows(2)
                                ->maxLength(200),
                            Textarea::make("overview_body.{$locale}")
                                ->label('Текст блока «Service overview»')
                                ->helperText('Пустая строка между абзацами разделяет их. Абзац, который начинается с «## », показывается как подзаголовок.')
                                ->rows(12)
                                ->maxLength(12000),
                            Textarea::make("advantages_heading.{$locale}")
                                ->label('Заголовок блока преимуществ')
                                ->helperText('Перенос строки сохраняется на сайте.')
                                ->rows(2)
                                ->maxLength(120),
                            TextInput::make("advantages_intro.{$locale}")
                                ->label('Текст рядом с заголовком преимуществ')
                                ->maxLength(200),
                            TextInput::make("quote_heading.{$locale}")
                                ->label('Заголовок формы быстрого расчёта')
                                ->placeholder('Get a road freight quote within 2 working hours.')
                                ->maxLength(120),
                        ], 'page'),
                        Repeater::make('facts')
                            ->label('Ключевые факты (под текстом)')
                            ->schema([
                                Grid::make(3)->schema(TranslatableTabs::inline(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("label.{$locale}")
                                    ->label('Подпись')
                                    ->placeholder('Transit time')
                                    ->required($isRequired)
                                    ->maxLength(40))),
                                Grid::make(3)->schema(TranslatableTabs::inline(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("value.{$locale}")
                                    ->label('Значение')
                                    ->placeholder('5–14 days')
                                    ->required($isRequired)
                                    ->maxLength(60))),
                            ])
                            ->defaultItems(0)
                            ->maxItems(6)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label']['en'] ?? null)
                            ->addActionLabel('Добавить факт'),
                        Repeater::make('advantages')
                            ->label('Преимущества (карточки)')
                            ->schema([
                                Select::make('icon')
                                    ->label('Иконка')
                                    ->options(FeatureIcon::class)
                                    ->required(),
                                Grid::make(3)->schema(TranslatableTabs::inline(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("title.{$locale}")
                                    ->label('Заголовок')
                                    ->required($isRequired)
                                    ->maxLength(60))),
                                Grid::make(3)->schema(TranslatableTabs::inline(fn (string $locale, bool $isRequired): Textarea => Textarea::make("text.{$locale}")
                                    ->label('Текст')
                                    ->rows(2)
                                    ->required($isRequired)
                                    ->maxLength(200))),
                            ])
                            ->defaultItems(0)
                            ->maxItems(9)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title']['en'] ?? null)
                            ->addActionLabel('Добавить преимущество'),
                        Repeater::make('faqs')
                            ->label('Вопросы и ответы об услуге')
                            ->helperText('Вопросы, которые клиенты задают поиску и ИИ: сроки, документы, стоимость. Первое предложение ответа — сам ответ.')
                            ->schema([
                                Grid::make(3)->schema(TranslatableTabs::inline(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("question.{$locale}")
                                    ->label('Вопрос')
                                    ->required($isRequired)
                                    ->maxLength(200))),
                                Grid::make(3)->schema(TranslatableTabs::inline(fn (string $locale, bool $isRequired): Textarea => Textarea::make("answer.{$locale}")
                                    ->label('Ответ')
                                    ->rows(4)
                                    ->required($isRequired)
                                    ->maxLength(1500))),
                            ])
                            ->defaultItems(0)
                            ->maxItems(12)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['question']['ru'] ?? $state['question']['en'] ?? null)
                            ->addActionLabel('Добавить вопрос'),
                    ]),
                SeoFields::section(),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->label('URL (slug)')
                            ->validationAttribute('URL (slug)')
                            ->helperText('Адрес страницы: /solutions/…')
                            ->required()
                            ->alphaDash()
                            ->maxLength(100)
                            ->unique(Solution::class, 'slug', ignoreRecord: true),
                        Select::make('icon')
                            ->label('Иконка в каталоге')
                            ->options(FeatureIcon::class),
                        ImageUpload::make('image', 'solutions')
                            ->label('Фото')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        SortOrderInput::make(),
                        Toggle::make('show_on_home')
                            ->label('Показывать в слайдере на главной')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('is_active')
                            ->label('Опубликовать в каталоге услуг (страница Solutions и страница услуги)')
                            ->default(true)
                            ->inline(false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
