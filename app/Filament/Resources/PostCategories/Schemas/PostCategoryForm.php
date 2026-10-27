<?php

namespace App\Filament\Resources\PostCategories\Schemas;

use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use App\Models\PostCategory;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PostCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("name.{$locale}")
                        ->label('Название')
                        ->placeholder('Trade routes')
                        ->required($isRequired)
                        ->maxLength(60)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Set $set, string $operation) use ($isRequired): void {
                            if ($isRequired && $operation === 'create') {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                ]),
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->label('URL (slug)')
                            ->validationAttribute('URL (slug)')
                            ->helperText('Используется в ссылке фильтра: /news?category=…')
                            ->required()
                            ->alphaDash()
                            ->maxLength(80)
                            ->unique(PostCategory::class, 'slug', ignoreRecord: true),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать в фильтре')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
