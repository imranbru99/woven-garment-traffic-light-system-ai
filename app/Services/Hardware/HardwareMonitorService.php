<?php

namespace App\Services\Hardware;

use App\Enums\AlertSeverity;
use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Events\AlertRaised;
use App\Jobs\SendAlertNotificationsJob;
use App\Models\Alert;
use App\Models\HardwareDevice;
use App\Models\HardwareDeviceLog;

class HardwareMonitorService
{
    public function detectOfflineDevices(): int
    {
        $timeoutSeconds = (int) config('hardware.heartbeat_timeout_seconds', 180);
        $cutoff = now()->subSeconds($timeoutSeconds);

        $staleDevices = HardwareDevice::withoutGlobalScopes()
            ->where('is_online', true)
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('last_heartbeat_at')
                    ->orWhere('last_heartbeat_at', '<', $cutoff);
            })
            ->with('workstation')
            ->get();

        $flagged = 0;

        foreach ($staleDevices as $device) {
            $device->update([
                'is_online' => false,
                'offline_alerted_at' => now(),
            ]);

            HardwareDeviceLog::withoutGlobalScopes()->create([
                'factory_id' => $device->factory_id,
                'hardware_device_id' => $device->id,
                'event_type' => 'offline',
                'payload' => ['last_heartbeat_at' => $device->last_heartbeat_at?->toIso8601String()],
            ]);

            $alert = Alert::withoutGlobalScopes()->create([
                'factory_id' => $device->factory_id,
                'line_id' => $device->workstation?->line_id,
                'workstation_id' => $device->workstation_id,
                'alert_type' => AlertType::HardwareOffline,
                'severity' => AlertSeverity::Warning,
                'status' => AlertStatus::Open,
                'escalation_level' => 0,
                'message' => __('tls.alerts.hardware_offline', [
                    'device' => $device->device_uid,
                    'workstation' => $device->workstation?->code ?? 'Unassigned',
                ]),
                'metadata' => ['hardware_device_id' => $device->id],
            ]);

            event(new AlertRaised($alert));
            SendAlertNotificationsJob::dispatch($alert->id);
            $flagged++;
        }

        return $flagged;
    }
}
