<?php

namespace App\Filament\Resources\Advantages;

use App\Filament\Resources\Advantages\Pages\CreateAdvantage;
use App\Filament\Resources\Advantages\Pages\EditAdvantage;
use App\Filament\Resources\Advantages\Pages\ListAdvantages;
use App\Filament\Resources\Advantages\Schemas\AdvantageForm;
use App\Filament\Resources\Advantages\Tables\AdvantagesTable;
use App\Filament\Support\HasContentReviewNavigation;
use App\Models\Advantage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AdvantageResource extends Resource
{
    use HasContentReviewNavigation;

    protected static ?string $model = Advantage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = 'Главная страница';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'преимущество';

    protected static ?string $pluralModelLabel = 'Преимущества (Why EGS)';

    public static function form(Schema $schema): Schema
    {
        return AdvantageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdvantagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdvantages::route('/'),
            'create' => CreateAdvantage::route('/create'),
            'edit' => EditAdvantage::route('/{record}/edit'),
        ];
    }
}
