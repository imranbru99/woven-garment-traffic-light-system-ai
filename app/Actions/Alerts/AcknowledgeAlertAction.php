<?php

namespace App\Actions\Alerts;

use App\Enums\AlertStatus;
use App\Jobs\PushHardwareLightJob;
use App\Models\Alert;
use App\Models\User;

class AcknowledgeAlertAction
{
    public function execute(Alert $alert, User $actor): Alert
    {
        $alert->update([
            'status' => AlertStatus::Acknowledged,
            'acknowledged_by' => $actor->id,
            'acknowledged_at' => now(),
        ]);

        // Silence buzzer on workstation hardware light while keeping Red color lit until re-inspection passes
        if ($alert->workstation_id) {
            PushHardwareLightJob::dispatch($alert->workstation_id, 'red', false);
        }

        return $alert->fresh();
    }
}
