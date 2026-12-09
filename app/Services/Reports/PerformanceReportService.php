<?php

namespace App\Services\Reports;

use App\Models\Buyer;
use App\Models\CorrectiveAction;
use App\Models\DailyLineSummary;
use App\Models\DailyOperatorSummary;
use Illuminate\Support\Collection;

class PerformanceReportService
{
    public function linePerformance(int $factoryId, string $fromDate, string $toDate): Collection
    {
        return DailyLineSummary::withoutGlobalScopes()
            ->where('daily_line_summaries.factory_id', $factoryId)
            ->whereBetween('summary_date', [$fromDate, $toDate])
            ->join('lines', 'lines.id', '=', 'daily_line_summaries.line_id')
            ->join('floors', 'floors.id', '=', 'lines.floor_id')
            ->groupBy('lines.id', 'lines.code', 'lines.name', 'floors.name')
            ->selectRaw(
                'lines.id as line_id, lines.code as line_code, lines.name as line_name, floors.name as floor_name,
                SUM(green_count) as green_count,
                SUM(yellow_count) as yellow_count,
                SUM(red_count) as red_count,
                SUM(endline_checked) as endline_checked,
                SUM(endline_pass) as endline_pass,
                SUM(endline_alter) as endline_alter,
                SUM(endline_reject) as endline_reject,
                SUM(endline_defects) as endline_defects,
                SUM(target_qty) as target_qty,
                SUM(actual_qty) as actual_qty,
                AVG(efficiency_pct) as efficiency_pct,
                SUM(downtime_minutes) as downtime_minutes'
            )
            ->orderBy('lines.code')
            ->get()
            ->map(function ($row): array {
                $checked = (int) $row->endline_checked;
                $dhu = $checked > 0 ? round(((int) $row->endline_defects / $checked) * 100, 2) : 0.0;
                $rft = $checked > 0 ? round(((int) $row->endline_pass / $checked) * 100, 2) : 0.0;

                return [
                    'line_id' => (int) $row->line_id,
                    'line_code' => $row->line_code,
                    'line_name' => $row->line_name,
                    'floor_name' => $row->floor_name,
                    'green_count' => (int) $row->green_count,
                    'yellow_count' => (int) $row->yellow_count,
                    'red_count' => (int) $row->red_count,
                    'endline_checked' => $checked,
                    'dhu' => $dhu,
                    'rft_pct' => $rft,
                    'target_qty' => (int) $row->target_qty,
                    'actual_qty' => (int) $row->actual_qty,
                    'efficiency_pct' => round((float) $row->efficiency_pct, 2),
                    'downtime_minutes' => (int) $row->downtime_minutes,
                ];
            });
    }

    public function operatorPerformance(int $factoryId, string $fromDate, string $toDate, int $limit = 30): Collection
    {
        return DailyOperatorSummary::withoutGlobalScopes()
            ->where('daily_operator_summaries.factory_id', $factoryId)
            ->whereBetween('summary_date', [$fromDate, $toDate])
            ->join('operators', 'operators.id', '=', 'daily_operator_summaries.operator_id')
            ->groupBy('operators.id', 'operators.employee_code', 'operators.name', 'operators.grade')
            ->selectRaw(
                'operators.id as operator_id, operators.employee_code, operators.name, operators.grade,
                SUM(inspections_count) as inspections_count,
                SUM(green_count) as green_count,
                SUM(yellow_count) as yellow_count,
                SUM(red_count) as red_count,
                SUM(checked_pieces) as checked_pieces,
                SUM(defective_pieces) as defective_pieces'
            )
            ->orderByDesc('red_count')
            ->limit($limit)
            ->get()
            ->map(function ($row): array {
                $checked = (int) $row->checked_pieces;
                $defectRate = $checked > 0 ? round(((int) $row->defective_pieces / $checked) * 100, 2) : 0.0;

                return [
                    'operator_id' => (int) $row->operator_id,
                    'employee_code' => $row->employee_code,
                    'name' => $row->name,
                    'grade' => $row->grade,
                    'inspections_count' => (int) $row->inspections_count,
                    'green_count' => (int) $row->green_count,
                    'yellow_count' => (int) $row->yellow_count,
                    'red_count' => (int) $row->red_count,
                    'defect_rate_pct' => $defectRate,
                ];
            });
    }

    public function buyerAuditPack(int $factoryId, int $buyerId, string $fromDate, string $toDate): array
    {
        $buyer = Buyer::withoutGlobalScopes()->where('factory_id', $factoryId)->findOrFail($buyerId);

        $summaries = DailyLineSummary::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('buyer_id', $buyerId)
            ->whereBetween('summary_date', [$fromDate, $toDate])
            ->with(['line:id,code,name', 'style:id,style_no,name'])
            ->orderByDesc('summary_date')
            ->get();

        $totalChecked = (int) $summaries->sum('endline_checked');
        $totalDefects = (int) $summaries->sum('endline_defects');
        $totalPass = (int) $summaries->sum('endline_pass');

        $capas = CorrectiveAction::withoutGlobalScopes()
            ->where('corrective_actions.factory_id', $factoryId)
            ->whereBetween('corrective_actions.created_at', ["{$fromDate} 00:00:00", "{$toDate} 23:59:59"])
            ->with(['workstation:id,code', 'inlineInspection:id,created_at,defective_pieces'])
            ->latest()
            ->limit(50)
            ->get();

        return [
            'buyer' => $buyer,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'kpis' => [
                'inline_green' => (int) $summaries->sum('green_count'),
                'inline_yellow' => (int) $summaries->sum('yellow_count'),
                'inline_red' => (int) $summaries->sum('red_count'),
                'endline_checked' => $totalChecked,
                'dhu' => $totalChecked > 0 ? round(($totalDefects / $totalChecked) * 100, 2) : 0.0,
                'rft_pct' => $totalChecked > 0 ? round(($totalPass / $totalChecked) * 100, 2) : 0.0,
                'capa_count' => $capas->count(),
                'capa_verified_count' => $capas->where('status.value', 'verified')->count(),
            ],
            'summaries' => $summaries,
            'capas' => $capas,
        ];
    }
}
