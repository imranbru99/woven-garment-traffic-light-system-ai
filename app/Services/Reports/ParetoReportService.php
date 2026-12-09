<?php

namespace App\Services\Reports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ParetoReportService
{
    /**
     * Compute Top Defects with Pareto cumulative percentage across inline + endline inspections.
     *
     * @return Collection<int, array{defect_type_id: int, code: string, name: string, name_bn: ?string, severity: string, count: int, share_pct: float, cumulative_pct: float}>
     */
    public function topDefects(
        int $factoryId,
        string $fromDate,
        string $toDate,
        ?int $lineId = null,
        int $limit = 10,
    ): Collection {
        $inlineQuery = DB::table('inline_inspection_defects as d')
            ->join('inline_inspections as i', 'i.id', '=', 'd.inline_inspection_id')
            ->join('defect_types as dt', 'dt.id', '=', 'd.defect_type_id')
            ->where('d.factory_id', $factoryId)
            ->whereBetween(DB::raw('DATE(i.created_at)'), [$fromDate, $toDate])
            ->when($lineId, fn ($q) => $q->where('i.line_id', $lineId))
            ->groupBy('dt.id', 'dt.code', 'dt.name', 'dt.name_bn', 'dt.severity')
            ->selectRaw('dt.id as defect_type_id, dt.code, dt.name, dt.name_bn, dt.severity, SUM(d.count) as total_count')
            ->get();

        $endlineQuery = DB::table('endline_inspection_defects as d')
            ->join('endline_inspections as e', 'e.id', '=', 'd.endline_inspection_id')
            ->join('defect_types as dt', 'dt.id', '=', 'd.defect_type_id')
            ->where('d.factory_id', $factoryId)
            ->whereBetween(DB::raw('DATE(e.inspected_at)'), [$fromDate, $toDate])
            ->when($lineId, fn ($q) => $q->where('e.line_id', $lineId))
            ->groupBy('dt.id', 'dt.code', 'dt.name', 'dt.name_bn', 'dt.severity')
            ->selectRaw('dt.id as defect_type_id, dt.code, dt.name, dt.name_bn, dt.severity, SUM(d.count) as total_count')
            ->get();

        $merged = [];
        foreach ([$inlineQuery, $endlineQuery] as $rows) {
            foreach ($rows as $row) {
                $id = (int) $row->defect_type_id;
                if (! isset($merged[$id])) {
                    $merged[$id] = [
                        'defect_type_id' => $id,
                        'code' => (string) $row->code,
                        'name' => (string) $row->name,
                        'name_bn' => $row->name_bn,
                        'severity' => (string) $row->severity,
                        'count' => 0,
                    ];
                }
                $merged[$id]['count'] += (int) $row->total_count;
            }
        }

        usort($merged, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $top = array_slice($merged, 0, $limit);
        $grandTotal = max(1, array_sum(array_column($merged, 'count')));

        $running = 0;
        $results = [];
        foreach ($top as $item) {
            $running += $item['count'];
            $item['share_pct'] = round(($item['count'] / $grandTotal) * 100, 2);
            $item['cumulative_pct'] = round(($running / $grandTotal) * 100, 2);
            $results[] = $item;
        }

        return collect($results);
    }
}
