<?php

namespace App\Actions\Production;

use App\Models\HourlyProductionLog;
use App\Models\Style;

class LogHourlyProductionAction
{
    public function execute(
        int $factoryId,
        int $lineId,
        string $productionDate,
        int $hourSlot,
        int $targetQty,
        int $actualQty,
        int $presentOperators,
        int $workingMinutes = 60,
        ?int $orderId = null,
        ?int $styleId = null,
        ?int $shiftId = null,
        int $passQty = 0,
        int $alterQty = 0,
        int $rejectQty = 0,
        ?int $recordedBy = null,
    ): HourlyProductionLog {
        $smv = 18.0;
        if ($styleId !== null) {
            $smv = (float) (Style::withoutGlobalScopes()->where('id', $styleId)->value('smv') ?? 18.0);
        }

        $smvEarned = round($actualQty * $smv, 2);
        $availableMinutes = max(1, $presentOperators * $workingMinutes);
        $efficiencyPct = $presentOperators > 0 ? round(($smvEarned / $availableMinutes) * 100, 2) : 0.0;

        return HourlyProductionLog::withoutGlobalScopes()->updateOrCreate(
            [
                'factory_id' => $factoryId,
                'line_id' => $lineId,
                'production_date' => $productionDate,
                'hour_slot' => $hourSlot,
            ],
            [
                'order_id' => $orderId,
                'style_id' => $styleId,
                'shift_id' => $shiftId,
                'target_qty' => $targetQty,
                'actual_qty' => $actualQty,
                'pass_qty' => $passQty ?: $actualQty,
                'alter_qty' => $alterQty,
                'reject_qty' => $rejectQty,
                'present_operators' => $presentOperators,
                'working_minutes' => $workingMinutes,
                'smv_earned' => $smvEarned,
                'efficiency_pct' => $efficiencyPct,
                'recorded_by' => $recordedBy,
            ],
        );
    }
}
