<?php

namespace App\Services\Summaries;

use App\Enums\TrafficLightStatus;
use App\Models\DailyLineSummary;
use App\Models\DailyOperatorSummary;
use App\Models\HourlyProductionLog;
use App\Models\InlineInspection;
use App\Models\Line;
use App\Models\LineStoppage;
use App\Services\Quality\EndlineMetricsService;

class SummaryAggregatorService
{
    public function __construct(private readonly EndlineMetricsService $endlineMetrics) {}

    public function rebuildForFactoryDate(int $factoryId, string $date): void
    {
        $lines = Line::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->with('activeAssignment.style')
            ->get();

        foreach ($lines as $line) {
            $this->rebuildLineDate($factoryId, $line, $date);
        }

        $this->rebuildOperatorDate($factoryId, $date);
    }

    public function rebuildLineDate(int $factoryId, Line $line, string $date): DailyLineSummary
    {
        $inlineRow = InlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $line->id)
            ->whereDate('created_at', $date)
            ->selectRaw(
                "COUNT(*) as total,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as greens,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as yellows,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as reds,
                COALESCE(SUM(checked_pieces), 0) as checked_sum,
                COALESCE(SUM(defective_pieces), 0) as defective_sum",
                [TrafficLightStatus::Green->value, TrafficLightStatus::Yellow->value, TrafficLightStatus::Red->value]
            )->first();

        $endline = $this->endlineMetrics->forLineOnDate($factoryId, $line->id, $date);

        $prodRow = HourlyProductionLog::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $line->id)
            ->whereDate('production_date', $date)
            ->selectRaw('COALESCE(SUM(target_qty), 0) as target_sum, COALESCE(SUM(actual_qty), 0) as actual_sum, COALESCE(AVG(efficiency_pct), 0) as avg_eff')
            ->first();

        $downtimeMinutes = (int) LineStoppage::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $line->id)
            ->whereDate('started_at', $date)
            ->sum('duration_minutes');

        $style = $line->activeAssignment?->style;

        return DailyLineSummary::withoutGlobalScopes()->updateOrCreate(
            [
                'factory_id' => $factoryId,
                'line_id' => $line->id,
                'summary_date' => $date,
            ],
            [
                'style_id' => $style?->id,
                'buyer_id' => $style?->buyer_id,
                'inline_inspections_count' => (int) ($inlineRow->total ?? 0),
                'green_count' => (int) ($inlineRow->greens ?? 0),
                'yellow_count' => (int) ($inlineRow->yellows ?? 0),
                'red_count' => (int) ($inlineRow->reds ?? 0),
                'total_checked_pieces' => (int) ($inlineRow->checked_sum ?? 0),
                'total_defective_pieces' => (int) ($inlineRow->defective_sum ?? 0),
                'endline_checked' => $endline->totalChecked,
                'endline_pass' => $endline->passCount,
                'endline_alter' => $endline->alterCount,
                'endline_reject' => $endline->rejectCount,
                'endline_defects' => $endline->totalDefects,
                'dhu' => $endline->dhu,
                'rft_pct' => $endline->rftPct,
                'defect_rate_pct' => $endline->defectRatePct,
                'target_qty' => (int) ($prodRow->target_sum ?? 0),
                'actual_qty' => (int) ($prodRow->actual_sum ?? 0),
                'efficiency_pct' => round((float) ($prodRow->avg_eff ?? 0), 2),
                'downtime_minutes' => $downtimeMinutes,
            ],
        );
    }

    public function rebuildOperatorDate(int $factoryId, string $date): void
    {
        $rows = InlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->whereDate('created_at', $date)
            ->groupBy('operator_id', 'line_id')
            ->selectRaw(
                "operator_id, line_id,
                COUNT(*) as total,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as greens,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as yellows,
                SUM(CASE WHEN computed_status = ? THEN 1 ELSE 0 END) as reds,
                COALESCE(SUM(checked_pieces), 0) as checked_sum,
                COALESCE(SUM(defective_pieces), 0) as defective_sum",
                [TrafficLightStatus::Green->value, TrafficLightStatus::Yellow->value, TrafficLightStatus::Red->value]
            )->get();

        foreach ($rows as $row) {
            $checked = (int) $row->checked_sum;
            $defective = (int) $row->defective_sum;
            $rate = $checked > 0 ? round(($defective / $checked) * 100, 2) : 0.0;

            DailyOperatorSummary::withoutGlobalScopes()->updateOrCreate(
                [
                    'factory_id' => $factoryId,
                    'operator_id' => $row->operator_id,
                    'summary_date' => $date,
                ],
                [
                    'line_id' => $row->line_id,
                    'inspections_count' => (int) $row->total,
                    'green_count' => (int) $row->greens,
                    'yellow_count' => (int) $row->yellows,
                    'red_count' => (int) $row->reds,
                    'checked_pieces' => $checked,
                    'defective_pieces' => $defective,
                    'defect_rate_pct' => $rate,
                ],
            );
        }
    }
}
