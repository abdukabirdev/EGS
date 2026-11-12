<?php

namespace App\Enums;

use App\Models\Setting;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The look of every button of the website (x-site.button), chosen in the admin panel: "Главная и контакты" → "Оформление".
 */
enum ButtonStyle: string implements HasDescription, HasLabel
{
    case Tactical = 'tactical';
    case FluidGlass = 'fluid_glass';
    case Classic = 'classic';

    /**
     * The style chosen in the admin panel; the tactical one (recommended by the designer) until another one is chosen.
     */
    public static function current(): self
    {
        return self::tryFrom((string) (Setting::group('appearance')['button_style'] ?? '')) ?? self::Tactical;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Tactical => 'Тактическая',
            self::FluidGlass => 'Жидкое стекло',
            self::Classic => 'Обычная',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Tactical => 'Прямоугольная, в угловых скобках, текст капсом. При наведении скобки расходятся, а текст «расшифровывается» из случайных символов.',
            self::FluidGlass => 'Скруглённая, как в макете. Синие и белые кнопки переливаются, как жидкое стекло, серые и голубые остаются обычными.',
            self::Classic => 'Скруглённая, как в макете Figma. При наведении плавно меняет цвет.',
        };
    }
}
