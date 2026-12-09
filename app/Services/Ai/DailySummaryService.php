<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiDailySummary;
use App\Models\DailyLineSummary;
use App\Models\Line;
use App\Services\Reports\ParetoReportService;

class DailySummaryService
{
    public function __construct(
        private readonly AiManager $ai,
        private readonly ParetoReportService $pareto,
    ) {}

    public function generateForLine(int $factoryId, int $lineId, string $date, string $locale = 'en'): AiDailySummary
    {
        if (! $this->ai->hasSufficientHistory($factoryId, $lineId)) {
            $log = $this->ai->budgetGuard()->logBlocked(
                $factoryId,
                AiFeature::DailySummary,
                'insufficient_data',
                'Insufficient inspection history for AI daily summary.'
            );

            return AiDailySummary::withoutGlobalScopes()->updateOrCreate(
                ['factory_id' => $factoryId, 'line_id' => $lineId, 'summary_date' => $date, 'locale' => $locale],
                [
                    'content' => __('tls.ai.not_enough_data', [], $locale),
                    'metrics_snapshot' => ['insufficient_data' => true],
                    'ai_call_log_id' => $log->id,
                ],
            );
        }

        $line = Line::withoutGlobalScopes()->where('factory_id', $factoryId)->findOrFail($lineId);
        $summary = DailyLineSummary::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $lineId)
            ->whereDate('summary_date', $date)
            ->first();

        $topDefects = $this->pareto->topDefects($factoryId, $date, $date, $lineId, 5)->all();

        $snapshot = [
            'line_code' => $line->code,
            'date' => $date,
            'inline_green' => $summary?->green_count ?? 0,
            'inline_yellow' => $summary?->yellow_count ?? 0,
            'inline_red' => $summary?->red_count ?? 0,
            'dhu' => $summary?->dhu ?? 0,
            'rft_pct' => $summary?->rft_pct ?? 0,
            'target_qty' => $summary?->target_qty ?? 0,
            'actual_qty' => $summary?->actual_qty ?? 0,
            'efficiency_pct' => $summary?->efficiency_pct ?? 0,
            'downtime_minutes' => $summary?->downtime_minutes ?? 0,
            'top_defects' => $topDefects,
        ];

        $languageInstruction = $locale === 'bn'
            ? 'Write a concise, practical quality briefing in clear Bangla (বাংলা) for a woven garment factory floor manager.'
            : 'Write a concise, practical quality briefing in plain English for a woven garment factory floor manager.';

        $systemPrompt = "You are a woven garment quality advisor. {$languageInstruction} Focus on Red flags, DHU, top defects, and concrete next-shift checks. Never suggest changing traffic light colours manually.";

        $result = $this->ai->safeComplete(
            factoryId: $factoryId,
            feature: AiFeature::DailySummary,
            systemPrompt: $systemPrompt,
            userPrompt: "Summarize quality and production performance for line {$line->code} on {$date}.",
            contextPayload: $snapshot,
        );

        return AiDailySummary::withoutGlobalScopes()->updateOrCreate(
            ['factory_id' => $factoryId, 'line_id' => $lineId, 'summary_date' => $date, 'locale' => $locale],
            [
                'content' => $result['content'],
                'metrics_snapshot' => $snapshot,
                'ai_call_log_id' => $result['log']->id,
            ],
        );
    }
}
