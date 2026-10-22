<?php

namespace App\Filament\Resources\Advantages\Schemas;

use App\Enums\AdvantageIcon;
use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AdvantageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("title.{$locale}")
                        ->label('Заголовок')
                        ->placeholder('International experience')
                        ->required($isRequired)
                        ->maxLength(100),
                    Textarea::make("description.{$locale}")
                        ->label('Описание')
                        ->rows(3)
                        ->maxLength(300),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('image')
                            ->label('Фоновое фото')
                            ->image()
                            ->disk('public')
                            ->directory('advantages')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        Select::make('icon')
                            ->label('Иконка')
                            ->options(AdvantageIcon::class),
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
