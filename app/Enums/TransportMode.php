<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Kinds of transport a regular route runs on, shown as tags on the solutions page.
 */
enum TransportMode: string implements HasLabel
{
    case Road = 'road';
    case Rail = 'rail';
    case Air = 'air';
    case Ocean = 'ocean';

    /**
     * The label in the current language (Russian in the admin panel).
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Road => __('Road'),
            self::Rail => __('Rail'),
            self::Air => __('Air'),
            self::Ocean => __('Ocean'),
        };
    }
}
