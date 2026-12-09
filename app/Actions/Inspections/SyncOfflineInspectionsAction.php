<?php

namespace App\Actions\Inspections;

use App\DTOs\InlineInspectionInputDto;
use App\DTOs\SyncBatchResultDto;
use App\Enums\InspectionType;
use Carbon\CarbonImmutable;
use Throwable;

class SyncOfflineInspectionsAction
{
    public function __construct(
        private readonly RecordInlineInspectionAction $recordAction,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function execute(int $factoryId, int $inspectorId, array $items): SyncBatchResultDto
    {
        $synced = [];
        $duplicates = [];
        $errors = [];

        // Sort chronologically by client_created_at so offline sequences replay accurately
        usort($items, static function (array $a, array $b): int {
            return strcmp((string) ($a['client_created_at'] ?? ''), (string) ($b['client_created_at'] ?? ''));
        });

        foreach ($items as $item) {
            $clientUuid = isset($item['client_uuid']) ? (string) $item['client_uuid'] : null;

            try {
                $dto = new InlineInspectionInputDto(
                    factoryId: $factoryId,
                    workstationId: (int) $item['workstation_id'],
                    operatorId: (int) $item['operator_id'],
                    inspectorId: $inspectorId,
                    checkedPieces: (int) $item['checked_pieces'],
                    defectivePieces: (int) $item['defective_pieces'],
                    defects: $item['defects'] ?? [],
                    inspectionType: InspectionType::tryFrom((string) ($item['inspection_type'] ?? 'routine')) ?? InspectionType::Routine,
                    machineId: isset($item['machine_id']) ? (int) $item['machine_id'] : null,
                    orderId: isset($item['order_id']) ? (int) $item['order_id'] : null,
                    styleId: isset($item['style_id']) ? (int) $item['style_id'] : null,
                    operationBulletinId: isset($item['operation_bulletin_id']) ? (int) $item['operation_bulletin_id'] : null,
                    bundleNo: $item['bundle_no'] ?? null,
                    heldBundles: $item['held_bundles'] ?? [],
                    notes: $item['notes'] ?? null,
                    clientUuid: $clientUuid,
                    clientCreatedAt: ! empty($item['client_created_at']) ? CarbonImmutable::parse($item['client_created_at']) : null,
                    deviceId: $item['device_id'] ?? null,
                );

                $result = $this->recordAction->execute($dto);

                if ($result['duplicate']) {
                    $duplicates[] = $result['inspection']->id;
                } else {
                    $synced[] = [
                        'id' => $result['inspection']->id,
                        'computed_status' => $result['inspection']->computed_status->value,
                        'next_due_at' => $result['inspection']->next_due_at?->toIso8601String(),
                        'blocked_reason' => $result['evaluation']?->blockedReason,
                        'is_repeated_red' => $result['evaluation']?->isRepeatedRed ?? false,
                    ];
                }
            } catch (Throwable $e) {
                $errors[] = [
                    'client_uuid' => $clientUuid,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return new SyncBatchResultDto($synced, $duplicates, $errors);
    }
}
