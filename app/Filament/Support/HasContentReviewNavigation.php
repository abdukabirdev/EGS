<?php

namespace App\Filament\Support;

/**
 * For the resources of website content: the sidebar badge counts the records the team has not checked yet (red) or
 * shows a green tick when all are ready.
 */
trait HasContentReviewNavigation
{
    public static function getNavigationBadge(): ?string
    {
        return ContentReviewStatus::navigationBadge(static::pendingReviewCount());
    }

    public static function getNavigationBadgeColor(): string
    {
        return ContentReviewStatus::navigationBadgeColor(static::pendingReviewCount());
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return ContentReviewStatus::navigationBadgeTooltip(static::pendingReviewCount(), static::getModel()::query()->count());
    }

    public static function pendingReviewCount(): int
    {
        /** @phpstan-ignore staticMethod.notFound (the models of the reviewed lists use HasContentReview) */
        return static::getModel()::query()->unreviewed()->count();
    }
}
