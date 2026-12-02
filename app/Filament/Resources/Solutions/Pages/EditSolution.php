<?php

namespace App\Filament\Resources\Solutions\Pages;

use App\Filament\Resources\Solutions\SolutionResource;
use App\Filament\Support\DeleteWhenUnused;
use App\Filament\Support\HasContentReviewAction;
use App\Models\Solution;
use Filament\Resources\Pages\EditRecord;

class EditSolution extends EditRecord
{
    use HasContentReviewAction;

    protected static string $resource = SolutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteWhenUnused::action(Solution::class, SolutionResource::isInUse(...), SolutionResource::KEPT_WHEN_IN_USE),
        ];
    }
}
