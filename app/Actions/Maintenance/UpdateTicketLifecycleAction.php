<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenanceStatus;
use App\Models\Machine;
use App\Models\MaintenanceTicket;
use Carbon\CarbonInterface;

class UpdateTicketLifecycleAction
{
    public function respond(MaintenanceTicket $ticket, int $technicianId, ?CarbonInterface $respondedAt = null): MaintenanceTicket
    {
        $now = $respondedAt ?? now();
        $responseMinutes = max(0, (int) $ticket->reported_at->diffInMinutes($now));

        $ticket->update([
            'assigned_to' => $technicianId,
            'status' => MaintenanceStatus::InProgress,
            'responded_at' => $now,
            'response_time_minutes' => $responseMinutes,
        ]);

        return $ticket->fresh();
    }

    public function resolve(
        MaintenanceTicket $ticket,
        string $resolutionNotes,
        ?string $partsUsed = null,
        ?CarbonInterface $resolvedAt = null,
    ): MaintenanceTicket {
        $now = $resolvedAt ?? now();
        $respondedAt = $ticket->responded_at ?? $ticket->reported_at;
        $repairMinutes = max(1, (int) $respondedAt->diffInMinutes($now));
        $responseMinutes = $ticket->response_time_minutes ?? max(0, (int) $ticket->reported_at->diffInMinutes($respondedAt));

        $ticket->update([
            'status' => MaintenanceStatus::Resolved,
            'responded_at' => $respondedAt,
            'resolved_at' => $now,
            'response_time_minutes' => $responseMinutes,
            'repair_time_minutes' => $repairMinutes,
            'resolution_notes' => $resolutionNotes,
            'parts_used' => $partsUsed,
        ]);

        Machine::withoutGlobalScopes()
            ->where('id', $ticket->machine_id)
            ->update([
                'status' => 'active',
                'last_serviced_at' => $now,
            ]);

        return $ticket->fresh();
    }
}
