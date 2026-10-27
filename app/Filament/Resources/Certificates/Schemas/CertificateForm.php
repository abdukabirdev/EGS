<?php

namespace App\Filament\Resources\Certificates\Schemas;

use App\Filament\Support\ImageUpload;
use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("title.{$locale}")
                        ->label('Название')
                        ->placeholder('ISO 9001:2015')
                        ->required($isRequired)
                        ->maxLength(120),
                    TextInput::make("description.{$locale}")
                        ->label('Подпись')
                        ->placeholder('Quality management system')
                        ->maxLength(160),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('issuer')
                            ->label('Кем выдан')
                            ->placeholder('Bureau Veritas')
                            ->maxLength(120)
                            ->columnSpanFull(),
                        ImageUpload::make('image', 'certificates')
                            ->label('Изображение (скан)')
                            ->helperText('Вертикальный скан документа, его видно в списке и при увеличении.')
                            ->maxSize(8192)
                            ->required(),
                        FileUpload::make('file')
                            ->label('Файл для скачивания (PDF)')
                            ->helperText('Если не загружен — скачивается изображение.')
                            ->acceptedFileTypes(['application/pdf'])
                            ->disk('public')
                            ->directory('certificates')
                            ->maxSize(20480),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
