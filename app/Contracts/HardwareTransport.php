<?php

namespace App\Contracts;

use App\Models\HardwareDevice;

interface HardwareTransport
{
    public function pushLightState(HardwareDevice $device, string $color, bool $buzzerActive): bool;
}
