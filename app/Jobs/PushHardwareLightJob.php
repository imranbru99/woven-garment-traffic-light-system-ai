<?php

namespace App\Jobs;

use App\Enums\HardwareTransportType;
use App\Models\HardwareDevice;
use App\Services\Hardware\HttpHardwareTransport;
use App\Services\Hardware\MqttHardwareTransport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PushHardwareLightJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $workstationId,
        public string $color,
        public bool $buzzerActive = false,
    ) {
        $this->onQueue('hardware');
    }

    public function handle(HttpHardwareTransport $http, MqttHardwareTransport $mqtt): void
    {
        if (! config('hardware.enabled', true)) {
            return;
        }

        $device = HardwareDevice::withoutGlobalScopes()
            ->where('workstation_id', $this->workstationId)
            ->first();

        if (! $device) {
            return;
        }

        $transport = $device->transport === HardwareTransportType::Mqtt && config('hardware.driver') === 'mqtt'
            ? $mqtt
            : $http;

        $transport->pushLightState($device, $this->color, $this->buzzerActive);
    }
}
