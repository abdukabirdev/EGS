<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Line illustrations shown under the company statistics on the home page.
 */
enum StatisticIcon: string implements HasLabel
{
    case Cargo = 'cargo';
    case Clients = 'clients';
    case Globe = 'globe';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cargo => 'Грузы (коробки)',
            self::Clients => 'Сеть клиентов',
            self::Globe => 'Глобус',
        };
    }

    /**
     * The Blade component that renders the illustration.
     */
    public function component(): string
    {
        return "icons.stat-{$this->value}";
    }
}
