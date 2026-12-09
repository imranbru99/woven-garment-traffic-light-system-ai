<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum GarmentType: string implements HasLabel
{
    case Shirt = 'shirt';
    case Trouser = 'trouser';
    case Jacket = 'jacket';
    case Denim = 'denim';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Shirt => 'Woven Shirt',
            self::Trouser => 'Woven Trouser / Chino',
            self::Jacket => 'Woven Jacket / Outerwear',
            self::Denim => 'Denim / Jeans',
            self::Other => 'Other Woven',
        };
    }
}
