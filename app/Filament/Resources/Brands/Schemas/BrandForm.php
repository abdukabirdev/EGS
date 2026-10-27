<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Filament\Support\ImageUpload;
use App\Filament\Support\SortOrderInput;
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
                        ImageUpload::make('logo', 'brands')
                            ->label('Логотип')
                            ->helperText('PNG или WebP на прозрачном фоне, тёмный логотип.')
                            ->maxSize(2048)
                            ->required()
                            ->columnSpanFull(),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
