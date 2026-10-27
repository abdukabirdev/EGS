<?php

namespace App\Filament\Resources\TeamMembers\Schemas;

use App\Filament\Support\ImageUpload;
use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use App\Models\Department;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeamMemberForm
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
                            ->label('Имя и фамилия')
                            ->placeholder('Rustam Karimov')
                            ->required()
                            ->maxLength(120),
                        Select::make('department_id')
                            ->label('Отдел')
                            ->options(fn (): array => Department::query()
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (Department $department): array => [$department->id => $department->translate('name')])
                                ->all())
                            ->searchable()
                            ->required(),
                    ]),
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("position.{$locale}")
                        ->label('Должность')
                        ->placeholder('Head of Logistics')
                        ->required($isRequired)
                        ->maxLength(120),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        ImageUpload::make('photo', 'team')
                            ->label('Фото')
                            ->helperText('Вертикальное, примерно 3:4. Без фото показывается заглушка.')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        TextInput::make('linkedin_url')
                            ->label('Ссылка на LinkedIn')
                            ->url()
                            ->maxLength(255),
                        Toggle::make('is_leader')
                            ->label('Показывать в блоке «Руководство» на странице «О компании»')
                            ->inline(false),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
