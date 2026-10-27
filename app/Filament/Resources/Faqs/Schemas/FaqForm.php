<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("question.{$locale}")
                        ->label('Вопрос')
                        ->placeholder('How do I calculate the cost of shipping?')
                        ->required($isRequired)
                        ->maxLength(200),
                    Textarea::make("answer.{$locale}")
                        ->label('Ответ')
                        ->rows(4)
                        ->required($isRequired)
                        ->maxLength(1500),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
