<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Small line icons that the admin panel can pick for services, their advantages and the "Why work at EGS" cards.
 */
enum FeatureIcon: string implements HasLabel
{
    case Truck = 'truck';
    case Plane = 'plane';
    case Ship = 'ship';
    case Train = 'train';
    case Package = 'package';
    case Layers = 'layers';
    case Bolt = 'bolt';
    case Route = 'route';
    case MapPin = 'map-pin';
    case Document = 'document';
    case Sliders = 'sliders';
    case Tag = 'tag';
    case TrendingUp = 'trending-up';
    case Globe = 'globe';
    case ShieldCheck = 'shield-check';
    case Users = 'users';
    case Clock = 'clock';
    case Briefcase = 'briefcase';

    public function getLabel(): string
    {
        return match ($this) {
            self::Truck => 'Грузовик',
            self::Plane => 'Самолёт',
            self::Ship => 'Корабль',
            self::Train => 'Поезд',
            self::Package => 'Посылка',
            self::Layers => 'Слои (мультимодальность)',
            self::Bolt => 'Молния (скорость)',
            self::Route => 'Маршрут',
            self::MapPin => 'Метка на карте',
            self::Document => 'Документ',
            self::Sliders => 'Настройки',
            self::Tag => 'Ценник',
            self::TrendingUp => 'Рост',
            self::Globe => 'Глобус',
            self::ShieldCheck => 'Щит с галочкой',
            self::Users => 'Люди',
            self::Clock => 'Часы',
            self::Briefcase => 'Портфель',
        };
    }

    /**
     * The Blade component that renders the icon.
     */
    public function component(): string
    {
        return "icons.feature.{$this->value}";
    }
}
