<?php

namespace App\Actions\Inspections;

use App\DTOs\InlineInspectionInputDto;
use App\DTOs\RuleEvaluationResultDto;
use App\Enums\AlertSeverity;
use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\BundleHoldStatus;
use App\Enums\CorrectiveActionStatus;
use App\Enums\TrafficLightStatus;
use App\Events\AlertRaised;
use App\Events\WorkstationStatusChanged;
use App\Jobs\PushHardwareLightJob;
use App\Jobs\SendAlertNotificationsJob;
use App\Models\Alert;
use App\Models\BundleHold;
use App\Models\CorrectiveAction;
use App\Models\DefectType;
use App\Models\InlineInspection;
use App\Models\InlineInspectionDefect;
use App\Models\LineAssignment;
use App\Models\Operator;
use App\Models\Workstation;
use App\Services\Quality\RuleResolverService;
use App\Services\Quality\TrafficLightRuleEngine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RecordInlineInspectionAction
{
    public function __construct(
        private readonly RuleResolverService $ruleResolver,
        private readonly TrafficLightRuleEngine $ruleEngine,
    ) {}

    /**
     * @return array{inspection: InlineInspection, evaluation: ?RuleEvaluationResultDto, duplicate: bool}
     */
    public function execute(InlineInspectionInputDto $input): array
    {
        $uuid = $input->clientUuid ?: (string) Str::uuid();

        // Idempotent offline sync check: never create duplicates for the same UUID
        $existing = InlineInspection::withoutGlobalScopes()
            ->where('id', $uuid)
            ->first();

        if ($existing) {
            if ((int) $existing->factory_id !== $input->factoryId) {
                throw new InvalidArgumentException('Inspection UUID belongs to another factory.');
            }

            return [
                'inspection' => $existing->load(['defects.defectType', 'workstation', 'operator']),
                'evaluation' => null,
                'duplicate' => true,
            ];
        }

        return DB::transaction(function () use ($input, $uuid): array {
            /** @var Workstation $workstation */
            $workstation = Workstation::withoutGlobalScopes()
                ->where('factory_id', $input->factoryId)
                ->lockForUpdate()
                ->findOrFail($input->workstationId);

            $assignment = LineAssignment::withoutGlobalScopes()
                ->where('factory_id', $input->factoryId)
                ->where('line_id', $workstation->line_id)
                ->where('status', 'active')
                ->latest('assigned_date')
                ->first();

            $orderId = $input->orderId ?? $assignment?->order_id;
            $styleId = $input->styleId ?? $assignment?->style_id;
            $buyerId = $assignment?->style?->buyer_id;

            $rule = $this->ruleResolver->resolve($input->factoryId, $buyerId, $styleId);

            // Resolve defect types & severities scoped to factory
            $defectTypeIds = collect($input->defects)->pluck('defect_type_id')->unique()->all();
            $defectTypes = DefectType::withoutGlobalScopes()
                ->where('factory_id', $input->factoryId)
                ->whereIn('id', $defectTypeIds)
                ->get()
                ->keyBy('id');

            $defectSeverities = [];
            foreach ($input->defects as $item) {
                $dt = $defectTypes->get($item['defect_type_id']);
                if ($dt) {
                    $defectSeverities[] = $dt->severity;
                }
            }

            // Determine whether an implemented CAPA exists awaiting verification for the current Red episode
            $hasImplementedCapa = false;
            if ($workstation->current_status === TrafficLightStatus::Red) {
                $hasImplementedCapa = CorrectiveAction::withoutGlobalScopes()
                    ->where('factory_id', $input->factoryId)
                    ->where('workstation_id', $workstation->id)
                    ->where('status', CorrectiveActionStatus::Implemented->value)
                    ->exists();
            }

            $evaluatedAt = $input->clientCreatedAt ?? CarbonImmutable::now(config('app.timezone', 'Asia/Dhaka'));
            $windowStart = $evaluatedAt->subHours($rule->repeated_red_window_hours);

            $priorRedsInWindow = InlineInspection::withoutGlobalScopes()
                ->where('factory_id', $input->factoryId)
                ->where('operator_id', $input->operatorId)
                ->where('computed_status', TrafficLightStatus::Red->value)
                ->where('created_at', '>=', $windowStart)
                ->count();

            $evaluation = $this->ruleEngine->evaluate(
                rule: $rule,
                checkedPieces: $input->checkedPieces,
                defectivePieces: $input->defectivePieces,
                defectSeverities: $defectSeverities,
                currentStatus: $workstation->current_status,
                inspectionType: $input->inspectionType,
                hasImplementedCapa: $hasImplementedCapa,
                priorRedsInWindow: $priorRedsInWindow,
                evaluatedAt: $evaluatedAt,
            );

            $todayRounds = InlineInspection::withoutGlobalScopes()
                ->where('factory_id', $input->factoryId)
                ->where('workstation_id', $workstation->id)
                ->whereDate('created_at', $evaluatedAt->toDateString())
                ->count();

            $heldBundles = $input->heldBundles;
            if ($evaluation->requiresBundleHold && empty($heldBundles) && ! empty($input->bundleNo)) {
                $heldBundles = [$input->bundleNo];
            }

            $inspection = InlineInspection::withoutGlobalScopes()->create([
                'id' => $uuid,
                'factory_id' => $input->factoryId,
                'line_id' => $workstation->line_id,
                'workstation_id' => $workstation->id,
                'operator_id' => $input->operatorId,
                'machine_id' => $input->machineId ?? $workstation->machine_id,
                'order_id' => $orderId,
                'style_id' => $styleId,
                'operation_bulletin_id' => $input->operationBulletinId ?? $workstation->current_operation_id,
                'inspector_id' => $input->inspectorId,
                'tls_rule_id' => $rule->exists ? $rule->id : null,
                'inspection_type' => $input->inspectionType,
                'round_number' => $todayRounds + 1,
                'sample_size' => $rule->sample_size,
                'checked_pieces' => $input->checkedPieces,
                'defective_pieces' => $input->defectivePieces,
                'has_critical_defect' => $evaluation->hasCriticalDefect,
                'previous_status' => $workstation->current_status,
                'computed_status' => $evaluation->computedStatus,
                'next_due_at' => $evaluation->nextDueAt,
                'bundle_no' => $input->bundleNo,
                'held_bundles' => $heldBundles ?: null,
                'notes' => $input->notes,
                'client_created_at' => $input->clientCreatedAt,
                'synced_at' => now(),
                'device_id' => $input->deviceId,
                'created_at' => $evaluatedAt,
            ]);

            foreach ($input->defects as $item) {
                $dt = $defectTypes->get($item['defect_type_id']);
                if (! $dt) {
                    continue;
                }

                InlineInspectionDefect::withoutGlobalScopes()->create([
                    'factory_id' => $input->factoryId,
                    'inline_inspection_id' => $inspection->id,
                    'defect_type_id' => $dt->id,
                    'count' => max(1, (int) ($item['count'] ?? 1)),
                    'severity_snapshot' => $dt->severity,
                    'remarks' => $item['remarks'] ?? null,
                    'created_at' => $evaluatedAt,
                ]);
            }

            // Update Workstation live state (denormalized for O(line) live board queries)
            $consecutiveReds = match ($evaluation->computedStatus) {
                TrafficLightStatus::Red => $workstation->consecutive_reds + 1,
                TrafficLightStatus::Green => 0,
                default => $workstation->consecutive_reds,
            };

            $workstation->update([
                'current_operator_id' => $input->operatorId,
                'current_status' => $evaluation->computedStatus,
                'last_inspected_at' => $evaluatedAt,
                'next_due_at' => $evaluation->nextDueAt,
                'consecutive_reds' => $consecutiveReds,
            ]);

            // Bundle Hold & Alert / CAPA lifecycle
            if ($evaluation->requiresBundleHold && ! empty($heldBundles)) {
                BundleHold::withoutGlobalScopes()->create([
                    'factory_id' => $input->factoryId,
                    'inline_inspection_id' => $inspection->id,
                    'line_id' => $workstation->line_id,
                    'workstation_id' => $workstation->id,
                    'bundle_numbers' => $heldBundles,
                    'quantity_held' => max($input->checkedPieces, 20),
                    'status' => BundleHoldStatus::Held,
                ]);
            }

            if ($evaluation->clearsRedFlag) {
                BundleHold::withoutGlobalScopes()
                    ->where('factory_id', $input->factoryId)
                    ->where('workstation_id', $workstation->id)
                    ->whereIn('status', [BundleHoldStatus::Held->value, BundleHoldStatus::Reworked->value])
                    ->update([
                        'status' => BundleHoldStatus::Released->value,
                        'released_by_inspection_id' => $inspection->id,
                        'released_at' => now(),
                    ]);

                CorrectiveAction::withoutGlobalScopes()
                    ->where('factory_id', $input->factoryId)
                    ->where('workstation_id', $workstation->id)
                    ->where('status', CorrectiveActionStatus::Implemented->value)
                    ->update([
                        'status' => CorrectiveActionStatus::Verified->value,
                        'verified_by_inspection_id' => $inspection->id,
                        'completed_at' => now(),
                    ]);

                Alert::withoutGlobalScopes()
                    ->where('factory_id', $input->factoryId)
                    ->where('workstation_id', $workstation->id)
                    ->whereIn('status', [AlertStatus::Open->value, AlertStatus::Acknowledged->value, AlertStatus::Escalated->value])
                    ->update([
                        'status' => AlertStatus::Resolved->value,
                        'resolved_by' => $input->inspectorId,
                        'resolved_at' => now(),
                    ]);
            }

            $raisedAlert = null;
            if ($evaluation->requiresAlert && $evaluation->blockedReason === null) {
                $lineCode = $workstation->line?->code ?? "Line #{$workstation->line_id}";
                $alertType = $evaluation->isRepeatedRed ? AlertType::RepeatedRed : AlertType::RedFlag;
                $message = $evaluation->isRepeatedRed
                    ? __('tls.alerts.repeated_red', [
                        'workstation' => $workstation->code,
                        'line' => $lineCode,
                        'count' => $evaluation->recentRedCount,
                        'hours' => $rule->repeated_red_window_hours,
                    ])
                    : __('tls.alerts.red_raised', [
                        'workstation' => $workstation->code,
                        'line' => $lineCode,
                        'defective' => $input->defectivePieces,
                    ]);

                $raisedAlert = Alert::withoutGlobalScopes()->create([
                    'factory_id' => $input->factoryId,
                    'line_id' => $workstation->line_id,
                    'workstation_id' => $workstation->id,
                    'operator_id' => $input->operatorId,
                    'inline_inspection_id' => $inspection->id,
                    'alert_type' => $alertType,
                    'severity' => AlertSeverity::Critical,
                    'status' => AlertStatus::Open,
                    'escalation_level' => $evaluation->isRepeatedRed ? 2 : 0,
                    'escalated_at' => $evaluation->isRepeatedRed ? now() : null,
                    'message' => $message,
                    'metadata' => [
                        'defective_pieces' => $input->defectivePieces,
                        'has_critical_defect' => $evaluation->hasCriticalDefect,
                        'suggest_retraining' => $evaluation->suggestRetraining,
                        'suggest_machine_check' => $evaluation->suggestMachineCheck,
                        'recent_red_count' => $evaluation->recentRedCount,
                    ],
                ]);

                if ($evaluation->suggestRetraining) {
                    Operator::withoutGlobalScopes()
                        ->where('id', $input->operatorId)
                        ->update(['retraining_recommended' => true]);
                }
            }

            DB::afterCommit(function () use ($workstation, $inspection, $evaluation, $raisedAlert): void {
                event(new WorkstationStatusChanged($workstation->fresh(), $inspection, $evaluation->isRepeatedRed));

                if ($raisedAlert) {
                    event(new AlertRaised($raisedAlert));
                    SendAlertNotificationsJob::dispatch($raisedAlert->id);
                }

                PushHardwareLightJob::dispatch($workstation->id, $evaluation->computedStatus->value, $evaluation->computedStatus === TrafficLightStatus::Red);
            });

            return [
                'inspection' => $inspection->load(['defects.defectType', 'workstation', 'operator']),
                'evaluation' => $evaluation,
                'duplicate' => false,
            ];
        });
    }
}
