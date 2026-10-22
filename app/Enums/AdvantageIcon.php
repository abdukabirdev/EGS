<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Icons shown on the "Why EGS" advantage cards on the home page.
 */
enum AdvantageIcon: string implements HasLabel
{
    case Route = 'route';
    case Partner = 'partner';
    case Network = 'network';

    public function getLabel(): string
    {
        return match ($this) {
            self::Route => 'Маршрут',
            self::Partner => 'Партнёр',
            self::Network => 'Сеть',
        };
    }

    /**
     * The Blade component that renders the icon.
     */
    public function component(): string
    {
        return "icons.advantage-{$this->value}";
    }
}
