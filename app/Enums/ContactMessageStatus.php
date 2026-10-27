<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ContactMessageStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Answered = 'answered';
    case Archived = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Новое',
            self::Answered => 'Отвечено',
            self::Archived => 'В архиве',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Answered => 'success',
            self::Archived => 'gray',
        };
    }
}
