<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum HardwareTransportType: string implements HasLabel
{
    case Http = 'http';
    case Mqtt = 'mqtt';

    public function getLabel(): string
    {
        return strtoupper($this->value);
    }
}
