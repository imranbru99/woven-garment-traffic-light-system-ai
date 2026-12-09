<?php

namespace App\Actions\Maintenance;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\Machine;
use App\Models\MaintenanceTicket;
use Illuminate\Support\Facades\DB;

class CreateMaintenanceTicketAction
{
    public function execute(
        int $factoryId,
        int $lineId,
        int $workstationId,
        int $machineId,
        int $reportedBy,
        string $issueSummary,
        MaintenancePriority $priority = MaintenancePriority::High,
        ?string $issueDetails = null,
        ?string $inlineInspectionId = null,
        ?int $alertId = null,
    ): MaintenanceTicket {
        return DB::transaction(function () use (
            $factoryId,
            $lineId,
            $workstationId,
            $machineId,
            $reportedBy,
            $issueSummary,
            $priority,
            $issueDetails,
            $inlineInspectionId,
            $alertId
        ): MaintenanceTicket {
            $ticket = MaintenanceTicket::withoutGlobalScopes()->create([
                'factory_id' => $factoryId,
                'line_id' => $lineId,
                'workstation_id' => $workstationId,
                'machine_id' => $machineId,
                'inline_inspection_id' => $inlineInspectionId,
                'alert_id' => $alertId,
                'priority' => $priority,
                'issue_summary' => $issueSummary,
                'issue_details' => $issueDetails,
                'status' => MaintenanceStatus::Open,
                'reported_by' => $reportedBy,
                'reported_at' => now(),
            ]);

            Machine::withoutGlobalScopes()
                ->where('factory_id', $factoryId)
                ->where('id', $machineId)
                ->update(['status' => 'under_maintenance']);

            return $ticket;
        });
    }
}
