<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('url')
                            ->label('Ссылка на сайт')
                            ->url()
                            ->maxLength(255),
                        FileUpload::make('logo')
                            ->label('Логотип')
                            ->helperText('PNG или SVG на прозрачном фоне, тёмный логотип.')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/svg+xml', 'image/webp'])
                            ->disk('public')
                            ->directory('brands')
                            ->maxSize(2048)
                            ->required()
                            ->columnSpanFull(),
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
