<?php

namespace App\DTOs;

final readonly class EndlineMetricsDto
{
    public function __construct(
        public int $totalChecked,
        public int $passCount,
        public int $alterCount,
        public int $rejectCount,
        public int $totalDefects,
        public float $dhu,
        public float $rftPct,
        public float $defectRatePct,
    ) {}

    public function toArray(): array
    {
        return [
            'total_checked' => $this->totalChecked,
            'pass_count' => $this->passCount,
            'alter_count' => $this->alterCount,
            'reject_count' => $this->rejectCount,
            'total_defects' => $this->totalDefects,
            'dhu' => $this->dhu,
            'rft_pct' => $this->rftPct,
            'defect_rate_pct' => $this->defectRatePct,
        ];
    }
}
