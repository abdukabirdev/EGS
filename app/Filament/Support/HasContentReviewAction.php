<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

/**
 * For the edit pages of website content: a button at the bottom of the form that saves the record and marks it as
 * checked and ready (green), or puts it back in work (red).
 */
trait HasContentReviewAction
{
    /**
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            ContentReviewStatus::recordAction(),
        ];
    }
}
