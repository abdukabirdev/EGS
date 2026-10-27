<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Cargo types offered in the quote forms.
 */
enum CargoType: string implements HasLabel
{
    case GeneralCargo = 'general';
    case SpareParts = 'spare_parts';
    case Textiles = 'textiles';
    case Food = 'food';
    case Equipment = 'equipment';
    case BuildingMaterials = 'building_materials';
    case Electronics = 'electronics';
    case DangerousGoods = 'dangerous_goods';
    case Other = 'other';

    /**
     * The label in the current language (Russian in the admin panel).
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::GeneralCargo => __('General cargo'),
            self::SpareParts => __('Spare parts'),
            self::Textiles => __('Textiles'),
            self::Food => __('Food products'),
            self::Equipment => __('Equipment & machinery'),
            self::BuildingMaterials => __('Building materials'),
            self::Electronics => __('Electronics'),
            self::DangerousGoods => __('Dangerous goods'),
            self::Other => __('Other'),
        };
    }
}
