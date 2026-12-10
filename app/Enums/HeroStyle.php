<?php

namespace App\Enums;

use App\Models\Setting;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The first screen of the home page, chosen in the admin panel: "Главная и контакты" → "Оформление".
 */
enum HeroStyle: string implements HasDescription, HasLabel
{
    case Globe = 'globe';
    case Film = 'film';
    case Animation = 'animation';

    /**
     * The style chosen in the admin panel; the photo animation until another one is chosen.
     */
    public static function current(): self
    {
        return self::tryFrom((string) (Setting::group('appearance')['hero_style'] ?? '')) ?? self::Film;
    }

    /**
     * Whether the first screen plays a story by the scroll (x-site.hero-crane) rather than the classic globe.
     */
    public function isAnimated(): bool
    {
        return $this !== self::Globe;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Globe => 'Глобус',
            self::Film => 'Фото-анимация',
            self::Animation => '3D-анимация',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Globe => 'Классический первый экран: видео и фото Земли из вкладки «Первый экран», крупный логотип внизу.',
            self::Film => 'Та же история при прокрутке, но из реалистичных фото: корабль на закате, кран опускает контейнер EGS на грузовик, грузовик на трассе (дорога сокращена таймлапсом со счётчиком километров), самолёт ночью взлетает, затемнение — и рассвет в Ташкенте. Начинается и заканчивается фото и видео Земли из вкладки «Первый экран». Рядом с каждым шагом — услуга из раздела «Решения».',
            self::Animation => 'Сначала классический первый экран с фото и видео Земли из вкладки «Первый экран»; при прокрутке камера ныряет к побережью и открывается порт. Дальше 3D-сцена при прокрутке: корабль с контейнером EGS приходит в порт, кран ставит контейнер на грузовик, дорога сокращена таймлапсом со счётчиком километров, грузовик подъезжает задом к рампе самолёта и контейнер заезжает в грузовой отсек, самолёт взлетает, затемнение — и самолёт уже в Ташкенте, контейнер выгружают на грузовик. Рядом с каждым шагом — услуга из раздела «Решения».',
        };
    }
}
