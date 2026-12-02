<?php

namespace App\Filament\Resources\Solutions;

use App\Filament\Resources\Solutions\Pages\CreateSolution;
use App\Filament\Resources\Solutions\Pages\EditSolution;
use App\Filament\Resources\Solutions\Pages\ListSolutions;
use App\Filament\Resources\Solutions\Schemas\SolutionForm;
use App\Filament\Resources\Solutions\Tables\SolutionsTable;
use App\Filament\Support\HasContentReviewNavigation;
use App\Models\Solution;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SolutionResource extends Resource
{
    use HasContentReviewNavigation;

    protected static ?string $model = Solution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Услуги';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'услугу';

    protected static ?string $pluralModelLabel = 'Услуги';

    /**
     * Why a service named in quote requests is not deleted: it would disappear from those requests.
     */
    public const string KEPT_WHEN_IN_USE = 'Услуги, указанные в заявках клиентов, не удаляются — иначе они пропадут из этих заявок. Чтобы убрать услугу с сайта, выключите «Опубликовать в каталоге услуг» и «Показывать в слайдере на главной».';

    public static function isInUse(Solution $solution): bool
    {
        return $solution->quoteRequests()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return SolutionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SolutionsTable::configure($table);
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
            'index' => ListSolutions::route('/'),
            'create' => CreateSolution::route('/create'),
            'edit' => EditSolution::route('/{record}/edit'),
        ];
    }
}
