<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('author_name')
                            ->label('Имя автора')
                            ->required()
                            ->maxLength(100),
                        FileUpload::make('photo')
                            ->label('Фото автора')
                            ->image()
                            ->avatar()
                            ->disk('public')
                            ->directory('testimonials')
                            ->maxSize(2048),
                    ]),
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("author_position.{$locale}")
                        ->label('Должность и компания')
                        ->placeholder('Marketing Director, Northline Studio')
                        ->maxLength(150),
                    Textarea::make("quote.{$locale}")
                        ->label('Текст отзыва')
                        ->rows(5)
                        ->required($isRequired)
                        ->maxLength(600),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('sort_order')
                            ->label('Порядок')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
