<?php

namespace App\Jobs\Ai;

use App\Services\Ai\RiskScoringService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ComputeRiskScoresJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $factoryId,
        public ?string $date = null,
    ) {
        $this->onQueue((string) config('ai.queue', 'ai'));
    }

    public function handle(RiskScoringService $service): void
    {
        $service->computeForFactory($this->factoryId, $this->date);
    }
}
