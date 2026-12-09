<?php

namespace App\Actions\Alerts;

use App\Actions\Maintenance\CreateMaintenanceTicketAction;
use App\Enums\CorrectiveActionStatus;
use App\Enums\MaintenancePriority;
use App\Enums\RootCauseCategory;
use App\Models\Alert;
use App\Models\CorrectiveAction;
use App\Models\InlineInspection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordCorrectiveAction
{
    public function __construct(
        private readonly CreateMaintenanceTicketAction $createMaintenanceTicket,
    ) {}

    /**
     * @param  array{
     *     root_cause_category: RootCauseCategory|string,
     *     root_cause_notes: string,
     *     action_taken: string,
     *     alert_id?: ?int,
     *     suggested_by_ai?: bool,
     *     requires_retraining?: bool,
     *     requires_machine_check?: bool,
     *     create_maintenance_ticket?: bool
     * }  $data
     */
    public function execute(InlineInspection $inspection, User $actor, array $data): CorrectiveAction
    {
        return DB::transaction(function () use ($inspection, $actor, $data): CorrectiveAction {
            $category = $data['root_cause_category'] instanceof RootCauseCategory
                ? $data['root_cause_category']
                : RootCauseCategory::from((string) $data['root_cause_category']);

            $requiresMachine = (bool) ($data['requires_machine_check'] ?? ($category === RootCauseCategory::MachineFault));

            $capa = CorrectiveAction::withoutGlobalScopes()->create([
                'factory_id' => $inspection->factory_id,
                'alert_id' => $data['alert_id'] ?? Alert::withoutGlobalScopes()
                    ->where('inline_inspection_id', $inspection->id)
                    ->value('id'),
                'inline_inspection_id' => $inspection->id,
                'workstation_id' => $inspection->workstation_id,
                'operator_id' => $inspection->operator_id,
                'root_cause_category' => $category,
                'root_cause_notes' => $data['root_cause_notes'],
                'action_taken' => $data['action_taken'],
                'suggested_by_ai' => (bool) ($data['suggested_by_ai'] ?? false),
                'requires_retraining' => (bool) ($data['requires_retraining'] ?? false),
                'requires_machine_check' => $requiresMachine,
                'status' => CorrectiveActionStatus::Implemented,
                'created_by' => $actor->id,
            ]);

            if (($data['create_maintenance_ticket'] ?? ($category === RootCauseCategory::MachineFault)) && $inspection->machine_id) {
                $this->createMaintenanceTicket->execute(
                    factoryId: (int) $inspection->factory_id,
                    lineId: (int) $inspection->line_id,
                    workstationId: (int) $inspection->workstation_id,
                    machineId: (int) $inspection->machine_id,
                    reportedBy: (int) $actor->id,
                    issueSummary: "Machine fault from Red TLS flag: {$data['root_cause_notes']}",
                    priority: MaintenancePriority::High,
                    inlineInspectionId: $inspection->id,
                    alertId: $capa->alert_id,
                );
            }

            return $capa;
        });
    }
}
