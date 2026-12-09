<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StoppageReason: string implements HasLabel
{
    case MachineBreakdown = 'machine_breakdown';
    case QualityRedHold = 'quality_red_hold';
    case MaterialShortage = 'material_shortage';
    case PowerOutage = 'power_outage';
    case StyleChangeover = 'style_changeover';
    case Absenteeism = 'absenteeism';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::MachineBreakdown => 'Machine Breakdown',
            self::QualityRedHold => 'Quality Red Hold',
            self::MaterialShortage => 'Cutting / Trim / Input Shortage',
            self::PowerOutage => 'Power / Utility Outage',
            self::StyleChangeover => 'Style Changeover / Layout',
            self::Absenteeism => 'Operator Absenteeism',
            self::Other => 'Other',
        };
    }
}
