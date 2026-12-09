<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DefectCategory: string implements HasLabel
{
    case Stitching = 'stitching';
    case Fabric = 'fabric';
    case Measurement = 'measurement';
    case Finishing = 'finishing';
    case Trim = 'trim';
    case Hardware = 'hardware';
    case Cleanliness = 'cleanliness';

    public function getLabel(): string
    {
        return match ($this) {
            self::Stitching => 'Stitching / Seam',
            self::Fabric => 'Fabric',
            self::Measurement => 'Measurement / Fit',
            self::Finishing => 'Finishing / Pressing',
            self::Trim => 'Trim / Label',
            self::Hardware => 'Hardware / Zipper / Button',
            self::Cleanliness => 'Spot / Stain / Cleanliness',
        };
    }
}
