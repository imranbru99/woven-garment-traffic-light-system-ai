<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BundleHoldStatus: string implements HasColor, HasLabel
{
    case Held = 'held';
    case Reworked = 'reworked';
    case Released = 'released';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Held => 'danger',
            self::Reworked => 'warning',
            self::Released => 'success',
        };
    }
}
