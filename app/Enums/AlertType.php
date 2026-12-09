<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AlertType: string implements HasLabel
{
    case RedFlag = 'red_flag';
    case RepeatedRed = 'repeated_red';
    case OverdueRecheck = 'overdue_recheck';
    case EscalationL1 = 'escalation_l1';
    case EscalationL2 = 'escalation_l2';
    case HardwareOffline = 'hardware_offline';
    case MachineDown = 'machine_down';

    public function getLabel(): string
    {
        return match ($this) {
            self::RedFlag => 'Red Flag Alert',
            self::RepeatedRed => 'Repeated Red Escalation',
            self::OverdueRecheck => 'Overdue Re-check',
            self::EscalationL1 => 'Level 1 Escalation',
            self::EscalationL2 => 'Level 2 Escalation',
            self::HardwareOffline => 'Hardware Light Offline',
            self::MachineDown => 'Machine Fault / Down',
        };
    }
}
