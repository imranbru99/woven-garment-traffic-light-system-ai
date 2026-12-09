<?php

namespace App\DTOs;

use App\Enums\InspectionType;
use Carbon\CarbonImmutable;

final readonly class InlineInspectionInputDto
{
    /**
     * @param  list<array{defect_type_id: int, count: int, remarks?: ?string}>  $defects
     * @param  list<string>  $heldBundles
     */
    public function __construct(
        public int $factoryId,
        public int $workstationId,
        public int $operatorId,
        public int $inspectorId,
        public int $checkedPieces,
        public int $defectivePieces,
        public array $defects = [],
        public InspectionType $inspectionType = InspectionType::Routine,
        public ?int $machineId = null,
        public ?int $orderId = null,
        public ?int $styleId = null,
        public ?int $operationBulletinId = null,
        public ?string $bundleNo = null,
        public array $heldBundles = [],
        public ?string $notes = null,
        public ?string $clientUuid = null,
        public ?CarbonImmutable $clientCreatedAt = null,
        public ?string $deviceId = null,
    ) {}
}
