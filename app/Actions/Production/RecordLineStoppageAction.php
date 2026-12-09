<?php

namespace App\Actions\Production;

use App\Enums\StoppageReason;
use App\Models\LineStoppage;
use Carbon\CarbonInterface;

class RecordLineStoppageAction
{
    public function start(
        int $factoryId,
        int $lineId,
        StoppageReason $reason,
        int $reportedBy,
        int $affectedOperators = 1,
        ?string $details = null,
        ?CarbonInterface $startedAt = null,
    ): LineStoppage {
        return LineStoppage::withoutGlobalScopes()->create([
            'factory_id' => $factoryId,
            'line_id' => $lineId,
            'reason_category' => $reason,
            'reason_details' => $details,
            'started_at' => $startedAt ?? now(),
            'affected_operators' => $affectedOperators,
            'reported_by' => $reportedBy,
        ]);
    }

    public function resolve(LineStoppage $stoppage, int $resolvedBy, ?CarbonInterface $endedAt = null): LineStoppage
    {
        $end = $endedAt ?? now();
        $duration = max(1, (int) $stoppage->started_at->diffInMinutes($end));

        $stoppage->update([
            'ended_at' => $end,
            'duration_minutes' => $duration,
            'resolved_by' => $resolvedBy,
        ]);

        return $stoppage->fresh();
    }
}
