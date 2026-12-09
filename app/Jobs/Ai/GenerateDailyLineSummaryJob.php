<?php

namespace App\Jobs\Ai;

use App\Services\Ai\DailySummaryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateDailyLineSummaryJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $factoryId,
        public int $lineId,
        public string $date,
        public string $locale = 'en',
    ) {
        $this->onQueue((string) config('ai.queue', 'ai'));
    }

    public function handle(DailySummaryService $service): void
    {
        $service->generateForLine($this->factoryId, $this->lineId, $this->date, $this->locale);
    }
}
