<?php

use App\Enums\DefectSeverity;
use App\Enums\InspectionType;
use App\Enums\TrafficLightStatus;
use App\Models\TlsRule;
use App\Services\Quality\TrafficLightRuleEngine;
use Carbon\CarbonImmutable;

function defaultRule(array $overrides = []): TlsRule
{
    return new TlsRule(array_merge([
        'factory_id' => 1,
        'name' => 'Default 7-piece Rule',
        'sample_size' => 7,
        'yellow_min_defective' => 1,
        'red_min_defective' => 2,
        'critical_defect_triggers_red' => true,
        'required_rounds_per_day' => 4,
        'green_recheck_minutes' => 120,
        'yellow_recheck_minutes' => 45,
        'red_recheck_minutes' => 20,
        'repeated_red_threshold' => 2,
        'repeated_red_window_hours' => 24,
        'escalation_l1_minutes' => 15,
        'escalation_l2_minutes' => 30,
        'require_capa_before_red_release' => true,
        'is_active' => true,
    ], $overrides));
}

it('returns Green when 0 defective pieces are found in a 7-piece sample', function (): void {
    $engine = new TrafficLightRuleEngine;
    $now = CarbonImmutable::parse('2026-12-09 09:00:00', 'Asia/Dhaka');

    $result = $engine->evaluate(
        rule: defaultRule(),
        checkedPieces: 7,
        defectivePieces: 0,
        evaluatedAt: $now,
    );

    expect($result->computedStatus)->toBe(TrafficLightStatus::Green)
        ->and($result->requiresAlert)->toBeFalse()
        ->and($result->requiresBundleHold)->toBeFalse()
        ->and($result->nextDueAt->toDateTimeString())->toBe('2026-12-09 11:00:00');
});

it('returns Yellow with shorter recheck interval when 1 non-critical defective piece is found', function (): void {
    $engine = new TrafficLightRuleEngine;
    $now = CarbonImmutable::parse('2026-12-09 09:00:00', 'Asia/Dhaka');

    $result = $engine->evaluate(
        rule: defaultRule(),
        checkedPieces: 7,
        defectivePieces: 1,
        defectSeverities: [DefectSeverity::Major],
        evaluatedAt: $now,
    );

    expect($result->computedStatus)->toBe(TrafficLightStatus::Yellow)
        ->and($result->requiresAlert)->toBeFalse()
        ->and($result->nextDueAt->toDateTimeString())->toBe('2026-12-09 09:45:00');
});

it('returns Red with bundle hold and alert when 2 or more defective pieces are found', function (): void {
    $engine = new TrafficLightRuleEngine;
    $now = CarbonImmutable::parse('2026-12-09 09:00:00', 'Asia/Dhaka');

    $result = $engine->evaluate(
        rule: defaultRule(),
        checkedPieces: 7,
        defectivePieces: 2,
        defectSeverities: [DefectSeverity::Minor, DefectSeverity::Major],
        evaluatedAt: $now,
    );

    expect($result->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($result->requiresAlert)->toBeTrue()
        ->and($result->requiresBundleHold)->toBeTrue()
        ->and($result->nextDueAt->toDateTimeString())->toBe('2026-12-09 09:20:00');
});

it('immediately triggers Red on any single critical defect (e.g. broken needle or sharp metal)', function (): void {
    $engine = new TrafficLightRuleEngine;

    $result = $engine->evaluate(
        rule: defaultRule(),
        checkedPieces: 7,
        defectivePieces: 1,
        defectSeverities: [DefectSeverity::Critical],
    );

    expect($result->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($result->hasCriticalDefect)->toBeTrue()
        ->and($result->requiresAlert)->toBeTrue()
        ->and($result->suggestMachineCheck)->toBeTrue();
});

it('prevents Red from returning to Green without an explicit re-inspection and CAPA', function (): void {
    $engine = new TrafficLightRuleEngine;
    $rule = defaultRule(['require_capa_before_red_release' => true]);

    // 1. Routine inspection with 0 defects CANNOT clear Red
    $routine = $engine->evaluate(
        rule: $rule,
        checkedPieces: 7,
        defectivePieces: 0,
        currentStatus: TrafficLightStatus::Red,
        inspectionType: InspectionType::Routine,
        hasImplementedCapa: true,
    );
    expect($routine->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($routine->clearsRedFlag)->toBeFalse()
        ->and($routine->blockedReason)->toContain('re-inspection');

    // 2. Re-inspection without CAPA CANNOT clear Red
    $noCapa = $engine->evaluate(
        rule: $rule,
        checkedPieces: 7,
        defectivePieces: 0,
        currentStatus: TrafficLightStatus::Red,
        inspectionType: InspectionType::Reinspection,
        hasImplementedCapa: false,
    );
    expect($noCapa->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($noCapa->clearsRedFlag)->toBeFalse()
        ->and($noCapa->blockedReason)->toContain('CAPA');

    // 3. Re-inspection with undersized sample CANNOT clear Red
    $smallSample = $engine->evaluate(
        rule: $rule,
        checkedPieces: 5,
        defectivePieces: 0,
        currentStatus: TrafficLightStatus::Red,
        inspectionType: InspectionType::Reinspection,
        hasImplementedCapa: true,
    );
    expect($smallSample->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($smallSample->clearsRedFlag)->toBeFalse();

    // 4. Re-inspection with 1 defect stays Red (never softens to Yellow)
    $oneDefect = $engine->evaluate(
        rule: $rule,
        checkedPieces: 7,
        defectivePieces: 1,
        defectSeverities: [DefectSeverity::Minor],
        currentStatus: TrafficLightStatus::Red,
        inspectionType: InspectionType::Reinspection,
        hasImplementedCapa: true,
    );
    expect($oneDefect->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($oneDefect->clearsRedFlag)->toBeFalse();

    // 5. Re-inspection with CAPA + full 7-piece sample + 0 defects CLEARS Red to Green
    $passed = $engine->evaluate(
        rule: $rule,
        checkedPieces: 7,
        defectivePieces: 0,
        currentStatus: TrafficLightStatus::Red,
        inspectionType: InspectionType::Reinspection,
        hasImplementedCapa: true,
    );
    expect($passed->computedStatus)->toBe(TrafficLightStatus::Green)
        ->and($passed->clearsRedFlag)->toBeTrue()
        ->and($passed->blockedReason)->toBeNull();
});

it('flags repeated Red for manager escalation, retraining, and machine check', function (): void {
    $engine = new TrafficLightRuleEngine;

    $result = $engine->evaluate(
        rule: defaultRule(['repeated_red_threshold' => 2]),
        checkedPieces: 7,
        defectivePieces: 2,
        defectSeverities: [DefectSeverity::Major],
        priorRedsInWindow: 1,
    );

    expect($result->computedStatus)->toBe(TrafficLightStatus::Red)
        ->and($result->isRepeatedRed)->toBeTrue()
        ->and($result->recentRedCount)->toBe(2)
        ->and($result->suggestRetraining)->toBeTrue()
        ->and($result->suggestMachineCheck)->toBeTrue();
});

it('rejects invalid sample counts', function (): void {
    $engine = new TrafficLightRuleEngine;

    expect(fn () => $engine->evaluate(defaultRule(), 0, 0))->toThrow(InvalidArgumentException::class);
    expect(fn () => $engine->evaluate(defaultRule(), 7, 8))->toThrow(InvalidArgumentException::class);
});
