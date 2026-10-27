<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The website form a quote request was sent from.
 */
enum QuoteRequestSource: string implements HasLabel
{
    case QuotePage = 'quote_page';
    case ServicePage = 'service_page';

    public function getLabel(): string
    {
        return match ($this) {
            self::QuotePage => 'Страница «Расчёт стоимости»',
            self::ServicePage => 'Быстрая форма на странице услуги',
        };
    }
}
