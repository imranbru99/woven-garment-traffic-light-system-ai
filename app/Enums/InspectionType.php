<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InspectionType: string implements HasLabel
{
    case Routine = 'routine';
    case Reinspection = 'reinspection';

    public function getLabel(): string
    {
        return match ($this) {
            self::Routine => 'Routine Round',
            self::Reinspection => 'Re-inspection',
        };
    }
}
