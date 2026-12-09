<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case FactoryAdmin = 'factory_admin';
    case QualityManager = 'quality_manager';
    case ProductionManager = 'production_manager';
    case LineChief = 'line_chief';
    case Supervisor = 'supervisor';
    case InlineQc = 'inline_qc';
    case EndlineQc = 'endline_qc';
    case Maintenance = 'maintenance';
    case Viewer = 'viewer';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::FactoryAdmin => 'Factory Admin',
            self::QualityManager => 'Quality Manager',
            self::ProductionManager => 'Production Manager',
            self::LineChief => 'Line Chief',
            self::Supervisor => 'Supervisor',
            self::InlineQc => 'Inline QC',
            self::EndlineQc => 'End-line QC',
            self::Maintenance => 'Maintenance',
            self::Viewer => 'Viewer (TV Display)',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
