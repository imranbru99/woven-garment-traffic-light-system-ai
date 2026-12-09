<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CorrectiveActionStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Implemented = 'implemented';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Implemented => 'Implemented (Awaiting Re-inspection)',
            self::Verified => 'Verified by Re-inspection',
            self::Rejected => 'Rejected',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Implemented => 'info',
            self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }
}
