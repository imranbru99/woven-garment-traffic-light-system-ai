<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TrafficLightStatus;
use App\Http\Controllers\Controller;
use App\Models\HardwareDevice;
use App\Models\HardwareDeviceLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HardwareDeviceController extends Controller
{
    public function heartbeat(Request $request): JsonResponse
    {
        /** @var HardwareDevice $device */
        $device = $request->attributes->get('hardware_device');

        $validated = $request->validate([
            'firmware_version' => ['nullable', 'string', 'max:32'],
            'rssi' => ['nullable', 'integer'],
            'uptime_seconds' => ['nullable', 'integer'],
        ]);

        $wasOffline = ! $device->is_online;
        $workstationStatus = $device->workstation?->current_status?->value ?? $device->current_light_color ?? 'off';
        $buzzer = $device->buzzer_active && $workstationStatus === TrafficLightStatus::Red->value;

        $device->update([
            'firmware_version' => $validated['firmware_version'] ?? $device->firmware_version,
            'current_light_color' => $workstationStatus,
            'is_online' => true,
            'last_heartbeat_at' => now(),
            'offline_alerted_at' => null,
            'metadata' => array_merge($device->metadata ?? [], [
                'rssi' => $validated['rssi'] ?? null,
                'uptime_seconds' => $validated['uptime_seconds'] ?? null,
            ]),
        ]);

        HardwareDeviceLog::withoutGlobalScopes()->create([
            'factory_id' => $device->factory_id,
            'hardware_device_id' => $device->id,
            'event_type' => $wasOffline ? 'reconnect' : 'heartbeat',
            'payload' => $validated,
        ]);

        return response()->json([
            'device_uid' => $device->device_uid,
            'workstation_code' => $device->workstation?->code,
            'color' => $workstationStatus,
            'buzzer' => $buzzer,
            'blink' => $workstationStatus === TrafficLightStatus::Red->value,
            'poll_interval_seconds' => 10,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        /** @var HardwareDevice $device */
        $device = $request->attributes->get('hardware_device');
        $color = $device->workstation?->current_status?->value ?? $device->current_light_color ?? 'off';

        return response()->json([
            'device_uid' => $device->device_uid,
            'color' => $color,
            'buzzer' => $device->buzzer_active && $color === TrafficLightStatus::Red->value,
            'blink' => $color === TrafficLightStatus::Red->value,
        ]);
    }
}
