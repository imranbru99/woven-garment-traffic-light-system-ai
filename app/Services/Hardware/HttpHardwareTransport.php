<?php

namespace App\Services\Hardware;

use App\Contracts\HardwareTransport;
use App\Models\HardwareDevice;
use App\Models\HardwareDeviceLog;

/**
 * Default HTTP driver: updates desired light state in DB so ESP32 units
 * fetch immediately on next poll/heartbeat (works reliably behind factory NAT/LAN without inbound ports).
 */
class HttpHardwareTransport implements HardwareTransport
{
    public function pushLightState(HardwareDevice $device, string $color, bool $buzzerActive): bool
    {
        $device->update([
            'current_light_color' => $color,
            'buzzer_active' => $buzzerActive,
        ]);

        HardwareDeviceLog::withoutGlobalScopes()->create([
            'factory_id' => $device->factory_id,
            'hardware_device_id' => $device->id,
            'event_type' => 'color_push',
            'payload' => [
                'transport' => 'http',
                'color' => $color,
                'buzzer' => $buzzerActive,
            ],
        ]);

        return true;
    }
}
