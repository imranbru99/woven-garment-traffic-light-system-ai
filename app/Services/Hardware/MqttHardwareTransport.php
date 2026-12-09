<?php

namespace App\Services\Hardware;

use App\Contracts\HardwareTransport;
use App\Models\HardwareDevice;
use App\Models\HardwareDeviceLog;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Throwable;

class MqttHardwareTransport implements HardwareTransport
{
    public function pushLightState(HardwareDevice $device, string $color, bool $buzzerActive): bool
    {
        $device->update([
            'current_light_color' => $color,
            'buzzer_active' => $buzzerActive,
        ]);

        $cfg = config('hardware.mqtt', []);
        $topic = rtrim((string) ($cfg['topic_prefix'] ?? 'tls/lights'), '/')."/{$device->device_uid}/command";
        $payload = json_encode([
            'device_uid' => $device->device_uid,
            'color' => $color,
            'buzzer' => $buzzerActive,
            'timestamp' => now()->toIso8601String(),
        ]);

        try {
            $client = new MqttClient(
                (string) ($cfg['host'] ?? '127.0.0.1'),
                (int) ($cfg['port'] ?? 1883),
                (string) ($cfg['client_id'] ?? 'tls-server').'-'.bin2hex(random_bytes(3)),
            );

            $settings = (new ConnectionSettings)
                ->setUsername($cfg['username'] ?: null)
                ->setPassword($cfg['password'] ?: null)
                ->setConnectTimeout(5);

            $client->connect($settings, true);
            $client->publish($topic, (string) $payload, MqttClient::QOS_AT_LEAST_ONCE, true);
            $client->disconnect();

            HardwareDeviceLog::withoutGlobalScopes()->create([
                'factory_id' => $device->factory_id,
                'hardware_device_id' => $device->id,
                'event_type' => 'color_push',
                'payload' => ['transport' => 'mqtt', 'topic' => $topic, 'color' => $color, 'buzzer' => $buzzerActive],
            ]);

            return true;
        } catch (Throwable $e) {
            Log::warning('[TLS MQTT] Failed publishing hardware light state', [
                'device_uid' => $device->device_uid,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
