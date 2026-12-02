<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Support\DeleteWhenUnused;
use App\Filament\Support\HasContentReviewAction;
use App\Models\Department;
use Filament\Resources\Pages\EditRecord;

class EditDepartment extends EditRecord
{
    use HasContentReviewAction;

    protected static string $resource = DepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteWhenUnused::action(Department::class, DepartmentResource::isInUse(...), DepartmentResource::KEPT_WHEN_IN_USE),
        ];
    }
}
