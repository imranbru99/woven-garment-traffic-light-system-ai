<?php

namespace App\Services\Quality;

use App\DTOs\RuleEvaluationResultDto;
use App\Enums\DefectSeverity;
use App\Enums\InspectionType;
use App\Enums\TrafficLightStatus;
use App\Models\TlsRule;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Deterministic Traffic Light System (TLS) Rule Engine.
 *
 * CRITICAL INVARIANT:
 * Colour decisions are 100% deterministic based on configured factory/buyer/style rules.
 * AI MUST NEVER decide or override the Traffic Light colour.
 */
final class TrafficLightRuleEngine
{
    /**
     * @param  list<DefectSeverity>  $defectSeverities
     */
    public function evaluate(
        TlsRule $rule,
        int $checkedPieces,
        int $defectivePieces,
        array $defectSeverities = [],
        TrafficLightStatus $currentStatus = TrafficLightStatus::Idle,
        InspectionType $inspectionType = InspectionType::Routine,
        bool $hasImplementedCapa = false,
        int $priorRedsInWindow = 0,
        ?CarbonImmutable $evaluatedAt = null,
    ): RuleEvaluationResultDto {
        if ($checkedPieces <= 0) {
            throw new InvalidArgumentException('Checked pieces must be greater than zero.');
        }

        if ($defectivePieces < 0 || $defectivePieces > $checkedPieces) {
            throw new InvalidArgumentException('Defective pieces must be between 0 and checked pieces.');
        }

        $now = $evaluatedAt ?? CarbonImmutable::now(config('app.timezone', 'Asia/Dhaka'));
        $reasons = [];

        $hasCriticalDefect = in_array(DefectSeverity::Critical, $defectSeverities, true);

        // Step 1: Compute deterministic base status
        if ($rule->critical_defect_triggers_red && $hasCriticalDefect) {
            $rawStatus = TrafficLightStatus::Red;
            $reasons[] = 'Critical defect detected — immediate Red flag triggered.';
        } elseif ($defectivePieces >= $rule->red_min_defective) {
            $rawStatus = TrafficLightStatus::Red;
            $reasons[] = sprintf(
                '%d defective pieces found (Red threshold >= %d).',
                $defectivePieces,
                $rule->red_min_defective
            );
        } elseif ($defectivePieces >= $rule->yellow_min_defective) {
            $rawStatus = TrafficLightStatus::Yellow;
            $reasons[] = sprintf(
                '%d defective piece(s) found (Yellow threshold >= %d).',
                $defectivePieces,
                $rule->yellow_min_defective
            );
        } else {
            $rawStatus = TrafficLightStatus::Green;
            $reasons[] = sprintf('0 defective pieces in %d checked — passed.', $checkedPieces);
        }

        // Step 2: Enforce Red -> Green release gate (Red returns to Green ONLY after passed re-inspection)
        $finalStatus = $rawStatus;
        $clearsRedFlag = false;
        $blockedReason = null;

        if ($currentStatus === TrafficLightStatus::Red) {
            if ($rawStatus !== TrafficLightStatus::Green) {
                // Red can never soften to Yellow; must achieve 0 defects on full re-inspection
                $finalStatus = TrafficLightStatus::Red;
                $reasons[] = 'Workstation remains Red until a clean (0-defect) re-inspection passes.';
            } elseif ($inspectionType !== InspectionType::Reinspection) {
                $finalStatus = TrafficLightStatus::Red;
                $blockedReason = 'Red workstation can only return to Green through an explicit re-inspection.';
                $reasons[] = $blockedReason;
            } elseif ($checkedPieces < $rule->sample_size) {
                $finalStatus = TrafficLightStatus::Red;
                $blockedReason = sprintf(
                    'Re-inspection requires full sample size of %d pieces (only %d checked).',
                    $rule->sample_size,
                    $checkedPieces
                );
                $reasons[] = $blockedReason;
            } elseif ($rule->require_capa_before_red_release && ! $hasImplementedCapa) {
                $finalStatus = TrafficLightStatus::Red;
                $blockedReason = 'Root cause and corrective action (CAPA) must be recorded before clearing Red to Green.';
                $reasons[] = $blockedReason;
            } else {
                $finalStatus = TrafficLightStatus::Green;
                $clearsRedFlag = true;
                $reasons[] = 'Re-inspection passed with 0 defects after corrective action — Red cleared to Green.';
            }
        }

        // Step 3: Calculate next due re-check timestamp
        $nextDueAt = match ($finalStatus) {
            TrafficLightStatus::Green => $now->addMinutes($rule->green_recheck_minutes),
            TrafficLightStatus::Yellow => $now->addMinutes($rule->yellow_recheck_minutes),
            TrafficLightStatus::Red => $now->addMinutes($rule->red_recheck_minutes),
            TrafficLightStatus::Idle => $now->addMinutes($rule->green_recheck_minutes),
        };

        // Step 4: Determine alerts, bundle holds, and repeated-Red escalations
        $isRed = $finalStatus === TrafficLightStatus::Red;
        $totalRedsInWindow = $isRed ? ($priorRedsInWindow + 1) : $priorRedsInWindow;
        $isRepeatedRed = $isRed && ($totalRedsInWindow >= $rule->repeated_red_threshold);

        if ($isRepeatedRed) {
            $reasons[] = sprintf(
                'Repeated Red detected (%d Red flags within %d hours) — escalate to Production & Quality Managers.',
                $totalRedsInWindow,
                $rule->repeated_red_window_hours
            );
        }

        return new RuleEvaluationResultDto(
            computedStatus: $finalStatus,
            hasCriticalDefect: $hasCriticalDefect,
            nextDueAt: $nextDueAt,
            requiresBundleHold: $isRed && $blockedReason === null,
            requiresAlert: $isRed,
            isRepeatedRed: $isRepeatedRed,
            recentRedCount: $totalRedsInWindow,
            suggestRetraining: $isRepeatedRed,
            suggestMachineCheck: $isRepeatedRed || $hasCriticalDefect,
            clearsRedFlag: $clearsRedFlag,
            blockedReason: $blockedReason,
            reasons: $reasons,
            rule: $rule,
        );
    }
}
