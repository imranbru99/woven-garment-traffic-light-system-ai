<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Enums\TrafficLightStatus;
use App\Models\AiRiskAssessment;
use App\Models\DailyOperatorSummary;
use App\Models\InlineInspection;
use App\Models\OperationBulletin;
use Illuminate\Support\Collection;

class RiskScoringService
{
    public function __construct(private readonly AiManager $ai) {}

    /**
     * Compute Red-risk scores (0-100) with explicit transparent reasons for operators & operations.
     * Shows "not enough data" when inspection history is below minimum threshold.
     *
     * @return Collection<int, AiRiskAssessment>
     */
    public function computeForFactory(int $factoryId, ?string $date = null): Collection
    {
        $assessmentDate = $date ?? now()->toDateString();

        if (! $this->ai->hasSufficientHistory($factoryId)) {
            $log = $this->ai->budgetGuard()->logBlocked(
                $factoryId,
                AiFeature::RiskScore,
                'insufficient_data',
                'Minimum inspection history not reached for risk scoring.'
            );

            $placeholder = AiRiskAssessment::withoutGlobalScopes()->updateOrCreate(
                [
                    'factory_id' => $factoryId,
                    'target_type' => 'operator',
                    'target_id' => 0,
                    'assessment_date' => $assessmentDate,
                ],
                [
                    'risk_score' => 0,
                    'risk_level' => 'insufficient_data',
                    'reasons' => [__('tls.ai.not_enough_data')],
                    'ai_call_log_id' => $log->id,
                ],
            );

            return collect([$placeholder]);
        }

        $windowStart = now()->subDays(14)->toDateString();
        $results = collect();

        // 1. Operator risk scores (deterministic feature scoring + optional AI phrasing)
        $operatorStats = DailyOperatorSummary::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('summary_date', '>=', $windowStart)
            ->groupBy('operator_id', 'line_id')
            ->selectRaw(
                'operator_id, line_id, SUM(inspections_count) as total_insp, SUM(red_count) as reds, SUM(yellow_count) as yellows, SUM(checked_pieces) as checked, SUM(defective_pieces) as defective'
            )
            ->get();

        foreach ($operatorStats as $stat) {
            $totalInsp = (int) $stat->total_insp;
            if ($totalInsp < 3) {
                continue;
            }

            $reds = (int) $stat->reds;
            $yellows = (int) $stat->yellows;
            $checked = max(1, (int) $stat->checked);
            $defectRate = ((int) $stat->defective / $checked) * 100;

            $score = min(100, (int) round(($reds * 28) + ($yellows * 10) + ($defectRate * 2.5)));
            $level = $score >= 70 ? 'high' : ($score >= 40 ? 'medium' : 'low');

            $reasons = [];
            if ($reds > 0) {
                $reasons[] = "{$reds} Red flag(s) in the last 14 days";
            }
            if ($yellows >= 2) {
                $reasons[] = "{$yellows} Yellow warnings indicating drifting seam quality";
            }
            if ($defectRate >= 10) {
                $reasons[] = sprintf('Elevated piece defect rate (%.1f%%)', $defectRate);
            }
            if (empty($reasons)) {
                $reasons[] = 'Consistent low defect rate across recent rounds';
            }

            $assessment = AiRiskAssessment::withoutGlobalScopes()->updateOrCreate(
                [
                    'factory_id' => $factoryId,
                    'target_type' => 'operator',
                    'target_id' => (int) $stat->operator_id,
                    'assessment_date' => $assessmentDate,
                ],
                [
                    'line_id' => $stat->line_id,
                    'risk_score' => $score,
                    'risk_level' => $level,
                    'reasons' => $reasons,
                ],
            );

            $results->push($assessment);
        }

        // 2. Operation risk scores
        $opStats = InlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->whereNotNull('operation_bulletin_id')
            ->where('created_at', '>=', now()->subDays(14))
            ->groupBy('operation_bulletin_id', 'line_id')
            ->selectRaw(
                'operation_bulletin_id, line_id, COUNT(*) as total_insp,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as reds,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as yellows',
                [TrafficLightStatus::Red->value, TrafficLightStatus::Yellow->value]
            )->get();

        foreach ($opStats as $stat) {
            if ((int) $stat->total_insp < 3) {
                continue;
            }
            $op = OperationBulletin::withoutGlobalScopes()->find($stat->operation_bulletin_id);
            $score = min(100, (int) round((((int) $stat->reds * 35) + ((int) $stat->yellows * 12)) + ($op?->is_critical_operation ? 10 : 0)));
            $level = $score >= 70 ? 'high' : ($score >= 40 ? 'medium' : 'low');

            $reasons = [];
            if ((int) $stat->reds > 0) {
                $reasons[] = "{$stat->reds} Red events on operation ".($op?->name ?? "#{$stat->operation_bulletin_id}");
            }
            if ($op?->is_critical_operation) {
                $reasons[] = 'Marked as critical woven garment operation';
            }
            if (empty($reasons)) {
                $reasons[] = 'Stable operation quality';
            }

            $results->push(AiRiskAssessment::withoutGlobalScopes()->updateOrCreate(
                [
                    'factory_id' => $factoryId,
                    'target_type' => 'operation',
                    'target_id' => (int) $stat->operation_bulletin_id,
                    'assessment_date' => $assessmentDate,
                ],
                [
                    'line_id' => $stat->line_id,
                    'risk_score' => $score,
                    'risk_level' => $level,
                    'reasons' => $reasons,
                ],
            ));
        }

        return $results;
    }
}
