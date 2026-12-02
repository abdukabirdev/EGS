<?php

namespace App\Filament\Resources\Directions\Schemas;

use App\Enums\FeatureIcon;
use App\Filament\Support\ImageUpload;
use App\Filament\Support\SeoFields;
use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use App\Models\Direction;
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

class DirectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Страна и описания')
                    ->columnSpanFull()
                    ->schema([
                        TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                            Grid::make(2)->schema([
                                TextInput::make("country.{$locale}")
                                    ->label('Страна или регион')
                                    ->placeholder('China')
                                    ->required($isRequired)
                                    ->maxLength(60)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, Set $set, string $operation) use ($isRequired): void {
                                        if ($isRequired && $operation === 'create') {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),
                                TextInput::make("transit_time.{$locale}")
                                    ->label('Срок доставки')
                                    ->placeholder('10–25 days')
                                    ->maxLength(40),
                            ]),
                            TextInput::make("title.{$locale}")
                                ->label('Заголовок страницы (H1)')
                                ->placeholder('Freight from China to Uzbekistan')
                                ->helperText('Главная фраза, по которой страницу ищут.')
                                ->required($isRequired)
                                ->maxLength(100),
                            Textarea::make("summary.{$locale}")
                                ->label('Описание в списке направлений')
                                ->rows(2)
                                ->maxLength(200),
                            Textarea::make("intro.{$locale}")
                                ->label('Подзаголовок страницы')
                                ->rows(2)
                                ->maxLength(300),
                        ], 'main'),
                    ]),
                Section::make('Страница направления')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        TranslatableTabs::make(fn (string $locale): array => [
                            Textarea::make("overview_heading.{$locale}")
                                ->label('Заголовок основного текста')
                                ->rows(2)
                                ->maxLength(200),
                            Textarea::make("overview_body.{$locale}")
                                ->label('Основной текст')
                                ->helperText('Пустая строка между абзацами разделяет их.')
                                ->rows(12)
                                ->maxLength(12000),
                            Textarea::make("options_heading.{$locale}")
                                ->label('Заголовок блока «Как доставить»')
                                ->helperText('Перенос строки сохраняется на сайте.')
                                ->rows(2)
                                ->maxLength(120),
                            TextInput::make("options_intro.{$locale}")
                                ->label('Текст рядом с заголовком')
                                ->maxLength(200),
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
                                    ->placeholder('10–25 days')
                                    ->required($isRequired)
                                    ->maxLength(60))),
                            ])
                            ->defaultItems(0)
                            ->maxItems(6)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label']['ru'] ?? $state['label']['en'] ?? null)
                            ->addActionLabel('Добавить факт'),
                        Repeater::make('options')
                            ->label('Способы доставки (карточки)')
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
                                    ->rows(3)
                                    ->required($isRequired)
                                    ->maxLength(300))),
                            ])
                            ->defaultItems(0)
                            ->maxItems(9)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title']['ru'] ?? $state['title']['en'] ?? null)
                            ->addActionLabel('Добавить способ доставки'),
                        Repeater::make('faqs')
                            ->label('Вопросы и ответы')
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
                            ->helperText('Адрес страницы: /directions/…')
                            ->required()
                            ->alphaDash()
                            ->maxLength(100)
                            ->unique(Direction::class, 'slug', ignoreRecord: true),
                        SortOrderInput::make(),
                        ImageUpload::make('image', 'directions')
                            ->label('Фото')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Опубликовать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
