<?php

namespace App\DTOs;

use App\Enums\TrafficLightStatus;
use App\Models\TlsRule;
use Carbon\CarbonImmutable;

final readonly class RuleEvaluationResultDto
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public TrafficLightStatus $computedStatus,
        public bool $hasCriticalDefect,
        public CarbonImmutable $nextDueAt,
        public bool $requiresBundleHold,
        public bool $requiresAlert,
        public bool $isRepeatedRed,
        public int $recentRedCount,
        public bool $suggestRetraining,
        public bool $suggestMachineCheck,
        public bool $clearsRedFlag,
        public ?string $blockedReason,
        public array $reasons,
        public TlsRule $rule,
    ) {}
}
