<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RootCauseCategory: string implements HasLabel
{
    case OperatorSkill = 'operator_skill';
    case MachineFault = 'machine_fault';
    case MaterialDefect = 'material_defect';
    case PatternCut = 'pattern_cut';
    case MethodProcess = 'method_process';
    case Environment = 'environment';

    public function getLabel(): string
    {
        return match ($this) {
            self::OperatorSkill => 'Operator Skill / Handling',
            self::MachineFault => 'Machine Tension / Needle / Feed Fault',
            self::MaterialDefect => 'Fabric / Thread / Trim Defect',
            self::PatternCut => 'Pattern / Cutting Accuracy',
            self::MethodProcess => 'Method / Folder / Gauge / Attachment',
            self::Environment => 'Lighting / Ergonomics / Cleanliness',
        };
    }
}
