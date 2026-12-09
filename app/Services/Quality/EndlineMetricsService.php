<?php

namespace App\Services\Quality;

use App\DTOs\EndlineMetricsDto;
use App\Enums\EndlineResult;
use App\Models\EndlineInspection;
use Illuminate\Database\Eloquent\Builder;

class EndlineMetricsService
{
    public function computeFromCounts(
        int $totalChecked,
        int $passCount,
        int $alterCount,
        int $rejectCount,
        int $totalDefects,
        ?int $firstTimeChecked = null,
        ?int $firstTimePass = null,
    ): EndlineMetricsDto {
        if ($totalChecked <= 0) {
            return new EndlineMetricsDto(0, 0, 0, 0, 0, 0.0, 0.0, 0.0);
        }

        $dhu = round(($totalDefects / $totalChecked) * 100, 2);

        $rftDenominator = $firstTimeChecked ?? $totalChecked;
        $rftNumerator = $firstTimePass ?? $passCount;
        $rftPct = $rftDenominator > 0 ? round(($rftNumerator / $rftDenominator) * 100, 2) : 0.0;

        $defectiveGarments = $alterCount + $rejectCount;
        $defectRatePct = round(($defectiveGarments / $totalChecked) * 100, 2);

        return new EndlineMetricsDto(
            totalChecked: $totalChecked,
            passCount: $passCount,
            alterCount: $alterCount,
            rejectCount: $rejectCount,
            totalDefects: $totalDefects,
            dhu: $dhu,
            rftPct: $rftPct,
            defectRatePct: $defectRatePct,
        );
    }

    public function computeForQuery(Builder $query): EndlineMetricsDto
    {
        $row = (clone $query)->selectRaw(
            "COUNT(*) as total_checked,
            SUM(CASE WHEN result = ? THEN 1 ELSE 0 END) as pass_count,
            SUM(CASE WHEN result = ? THEN 1 ELSE 0 END) as alter_count,
            SUM(CASE WHEN result = ? THEN 1 ELSE 0 END) as reject_count,
            COALESCE(SUM(defect_count), 0) as total_defects,
            SUM(CASE WHEN is_recheck = 0 THEN 1 ELSE 0 END) as first_time_checked,
            SUM(CASE WHEN is_recheck = 0 AND result = ? THEN 1 ELSE 0 END) as first_time_pass",
            [
                EndlineResult::Pass->value,
                EndlineResult::Alter->value,
                EndlineResult::Reject->value,
                EndlineResult::Pass->value,
            ]
        )->first();

        return $this->computeFromCounts(
            totalChecked: (int) ($row->total_checked ?? 0),
            passCount: (int) ($row->pass_count ?? 0),
            alterCount: (int) ($row->alter_count ?? 0),
            rejectCount: (int) ($row->reject_count ?? 0),
            totalDefects: (int) ($row->total_defects ?? 0),
            firstTimeChecked: (int) ($row->first_time_checked ?? 0),
            firstTimePass: (int) ($row->first_time_pass ?? 0),
        );
    }

    public function forLineOnDate(int $factoryId, int $lineId, string $date): EndlineMetricsDto
    {
        $query = EndlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $lineId)
            ->whereDate('inspected_at', $date);

        return $this->computeForQuery($query);
    }
}
