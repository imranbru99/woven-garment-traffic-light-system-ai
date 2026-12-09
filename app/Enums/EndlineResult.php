<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EndlineResult: string implements HasColor, HasLabel
{
    case Pass = 'pass';
    case Alter = 'alter';
    case Reject = 'reject';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pass => 'Pass',
            self::Alter => 'Alter / Rework',
            self::Reject => 'Reject',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pass => 'success',
            self::Alter => 'warning',
            self::Reject => 'danger',
        };
    }
}
