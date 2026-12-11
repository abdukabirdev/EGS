<?php

namespace App\Enums;

use App\Models\Setting;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The look of the logos of the "Trusted brands" strip (x-site.brands-strip), chosen in the admin panel: "Главная и контакты" → "Оформление".
 */
enum BrandLogoStyle: string implements HasDescription, HasLabel
{
    case Colour = 'colour';
    case Grey = 'grey';

    /**
     * The style chosen in the admin panel; the logos keep their own colours until another one is chosen.
     */
    public static function current(): self
    {
        return self::tryFrom((string) (Setting::group('appearance')['brand_logo_style'] ?? '')) ?? self::Colour;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Colour => 'Цветные',
            self::Grey => 'Бесцветные',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Colour => 'Логотипы в своих цветах, как их загрузили.',
            self::Grey => 'Логотипы серые и чуть прозрачные, спокойнее на фоне страницы. Логотип становится цветным, когда на него наводят мышь.',
        };
    }
}
