<?php

use App\Enums\AlertType;
use App\Enums\HardwareTransportType;
use App\Enums\TrafficLightStatus;
use App\Models\Alert;
use App\Models\Factory;
use App\Models\Floor;
use App\Models\HardwareDevice;
use App\Models\Line;
use App\Models\Unit;
use App\Models\Workstation;
use App\Services\Hardware\HardwareMonitorService;

it('authenticates ESP32 devices by token, processes heartbeats, and raises offline alerts', function (): void {
    $factory = Factory::create(['code' => 'FAC-HW', 'name' => 'Hardware Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'U1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'F1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'L1']);
    $ws = Workstation::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'line_id' => $line->id,
        'code' => 'WS-01',
        'sequence_no' => 1,
        'current_status' => TrafficLightStatus::Red,
    ]);

    $plainToken = HardwareDevice::generateToken();
    $device = HardwareDevice::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'workstation_id' => $ws->id,
        'device_uid' => 'ESP32-TEST-01',
        'name' => 'Station 1 Light',
        'transport' => HardwareTransportType::Http,
        'api_token_hash' => HardwareDevice::hashToken($plainToken),
        'buzzer_active' => true,
        'is_online' => false,
    ]);

    // 1. Reject bad token
    $this->postJson('/api/v1/hardware/heartbeat', [], [
        'X-Device-Uid' => 'ESP32-TEST-01',
        'Authorization' => 'Bearer invalid-token',
    ])->assertUnauthorized();

    // 2. Valid token returns current workstation color + buzzer + blink
    $res = $this->postJson('/api/v1/hardware/heartbeat', [
        'firmware_version' => '1.0.0',
        'rssi' => -55,
    ], [
        'X-Device-Uid' => 'ESP32-TEST-01',
        'Authorization' => "Bearer {$plainToken}",
    ]);

    $res->assertOk()
        ->assertJsonPath('color', 'red')
        ->assertJsonPath('buzzer', true)
        ->assertJsonPath('blink', true);

    expect($device->fresh()->is_online)->toBeTrue();

    // 3. Simulate stale heartbeat -> offline detector flags device and creates alert
    HardwareDevice::withoutGlobalScopes()->where('id', $device->id)->update([
        'last_heartbeat_at' => now()->subMinutes(10),
    ]);

    $flagged = app(HardwareMonitorService::class)->detectOfflineDevices();
    expect($flagged)->toBe(1)
        ->and($device->fresh()->is_online)->toBeFalse()
        ->and(Alert::withoutGlobalScopes()->where('alert_type', AlertType::HardwareOffline->value)->exists())->toBeTrue();
});
