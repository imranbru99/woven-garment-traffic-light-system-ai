<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DefectSeverity: string implements HasColor, HasLabel
{
    case Minor = 'minor';
    case Major = 'major';
    case Critical = 'critical';

    public function getLabel(): string
    {
        return match ($this) {
            self::Minor => __('tls.severity.minor'),
            self::Major => __('tls.severity.major'),
            self::Critical => __('tls.severity.critical'),
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Minor => 'info',
            self::Major => 'warning',
            self::Critical => 'danger',
        };
    }
}
