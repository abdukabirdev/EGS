<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Topics of the "Write to us" form on the contacts page.
 */
enum ContactTopic: string implements HasLabel
{
    case General = 'general';
    case Partnership = 'partnership';
    case Media = 'media';
    case Feedback = 'feedback';

    /**
     * The label in the current language (Russian in the admin panel).
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::General => __('General question'),
            self::Partnership => __('Partnership'),
            self::Media => __('Media'),
            self::Feedback => __('Feedback'),
        };
    }
}
