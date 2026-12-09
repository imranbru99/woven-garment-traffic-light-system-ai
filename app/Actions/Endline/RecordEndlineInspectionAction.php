<?php

namespace App\Actions\Endline;

use App\Enums\EndlineResult;
use App\Models\DefectType;
use App\Models\EndlineInspection;
use App\Models\EndlineInspectionDefect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordEndlineInspectionAction
{
    /**
     * @param  array{
     *     id?: ?string,
     *     factory_id: int,
     *     line_id: int,
     *     order_id: int,
     *     style_id: int,
     *     order_color_id?: ?int,
     *     order_size_id?: ?int,
     *     inspector_id: int,
     *     garment_barcode?: ?string,
     *     result: EndlineResult|string,
     *     is_recheck?: bool,
     *     notes?: ?string,
     *     defects?: list<array{defect_type_id: int, count?: int, operation_bulletin_id?: ?int, operator_id?: ?int}>
     * }  $data
     */
    public function execute(array $data): EndlineInspection
    {
        $uuid = ! empty($data['id']) ? (string) $data['id'] : (string) Str::uuid();
        $existing = EndlineInspection::withoutGlobalScopes()->find($uuid);
        if ($existing) {
            return $existing->load('defects');
        }

        return DB::transaction(function () use ($data, $uuid): EndlineInspection {
            $result = $data['result'] instanceof EndlineResult
                ? $data['result']
                : EndlineResult::from((string) $data['result']);

            $defects = $data['defects'] ?? [];
            $totalDefectCount = $result === EndlineResult::Pass
                ? 0
                : max(count($defects) > 0 ? array_sum(array_map(fn ($d) => max(1, (int) ($d['count'] ?? 1)), $defects)) : 1, 1);

            $inspection = EndlineInspection::withoutGlobalScopes()->create([
                'id' => $uuid,
                'factory_id' => $data['factory_id'],
                'line_id' => $data['line_id'],
                'order_id' => $data['order_id'],
                'style_id' => $data['style_id'],
                'order_color_id' => $data['order_color_id'] ?? null,
                'order_size_id' => $data['order_size_id'] ?? null,
                'inspector_id' => $data['inspector_id'],
                'garment_barcode' => $data['garment_barcode'] ?? null,
                'result' => $result,
                'is_recheck' => (bool) ($data['is_recheck'] ?? false),
                'defect_count' => $totalDefectCount,
                'notes' => $data['notes'] ?? null,
                'inspected_at' => $data['inspected_at'] ?? now(),
            ]);

            if (! empty($defects)) {
                $defectTypes = DefectType::withoutGlobalScopes()
                    ->where('factory_id', $data['factory_id'])
                    ->whereIn('id', array_column($defects, 'defect_type_id'))
                    ->get()
                    ->keyBy('id');

                foreach ($defects as $item) {
                    $dt = $defectTypes->get($item['defect_type_id']);
                    if (! $dt) {
                        continue;
                    }

                    EndlineInspectionDefect::withoutGlobalScopes()->create([
                        'factory_id' => $data['factory_id'],
                        'endline_inspection_id' => $inspection->id,
                        'defect_type_id' => $dt->id,
                        'operation_bulletin_id' => $item['operation_bulletin_id'] ?? null,
                        'operator_id' => $item['operator_id'] ?? null,
                        'count' => max(1, (int) ($item['count'] ?? 1)),
                        'severity_snapshot' => $dt->severity,
                    ]);
                }
            }

            return $inspection->load('defects');
        });
    }
}
