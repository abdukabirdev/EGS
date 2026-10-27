<?php

namespace App\Filament\Resources\Vacancies\Schemas;

use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use App\Models\Department;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VacancyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("title.{$locale}")
                        ->label('Должность')
                        ->placeholder('Sales Manager')
                        ->required($isRequired)
                        ->maxLength(120),
                    Textarea::make("description.{$locale}")
                        ->label('Короткое описание')
                        ->rows(2)
                        ->maxLength(300),
                    TextInput::make("location.{$locale}")
                        ->label('Город')
                        ->placeholder('Tashkent / Hybrid')
                        ->maxLength(80),
                    TextInput::make("employment_type.{$locale}")
                        ->label('Занятость')
                        ->placeholder('Full-time')
                        ->maxLength(80),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('department_id')
                            ->label('Отдел')
                            ->helperText('По отделам фильтруется список вакансий.')
                            ->options(fn (): array => Department::query()
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (Department $department): array => [$department->id => $department->translate('name')])
                                ->all())
                            ->searchable(),
                        TextInput::make('apply_url')
                            ->label('Ссылка на вакансию на hh.uz')
                            ->url()
                            ->maxLength(255),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Вакансия открыта')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
