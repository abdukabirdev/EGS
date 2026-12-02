<?php

namespace App\Filament\Resources\Departments;

use App\Filament\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Resources\Departments\Pages\EditDepartment;
use App\Filament\Resources\Departments\Pages\ListDepartments;
use App\Filament\Resources\Departments\Schemas\DepartmentForm;
use App\Filament\Resources\Departments\Tables\DepartmentsTable;
use App\Filament\Support\HasContentReviewNavigation;
use App\Models\Department;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DepartmentResource extends Resource
{
    use HasContentReviewNavigation;

    protected static ?string $model = Department::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Команда и карьера';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'отдел';

    protected static ?string $pluralModelLabel = 'Отделы';

    /**
     * Why a department with team members is not deleted: the team page shows people by department.
     */
    public const string KEPT_WHEN_IN_USE = 'Отделы, в которых есть сотрудники, не удаляются: сначала переведите сотрудников в другой отдел — на странице «Наша команда» люди показываются по отделам.';

    public static function isInUse(Department $department): bool
    {
        return $department->teamMembers()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return DepartmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DepartmentsTable::configure($table);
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
            'index' => ListDepartments::route('/'),
            'create' => CreateDepartment::route('/create'),
            'edit' => EditDepartment::route('/{record}/edit'),
        ];
    }
}
