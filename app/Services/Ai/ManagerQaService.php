<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiQaConversation;
use App\Models\DailyOperatorSummary;
use App\Models\MaintenanceTicket;
use App\Models\User;
use App\Services\Reports\ParetoReportService;
use App\Services\Reports\PerformanceReportService;

/**
 * Natural-language Manager Q&A backed ONLY by predefined safe Eloquent query tools.
 * Raw AI-written SQL is strictly prohibited.
 */
class ManagerQaService
{
    public function __construct(
        private readonly AiManager $ai,
        private readonly ParetoReportService $pareto,
        private readonly PerformanceReportService $performance,
    ) {}

    public function ask(User $user, int $factoryId, string $question, ?string $locale = null): AiQaConversation
    {
        $locale ??= $user->locale ?: 'en';
        $from = now()->subDays(6)->toDateString();
        $to = now()->toDateString();

        // Select predefined safe read-only query tools based on intent keywords
        $q = mb_strtolower($question);
        $toolsUsed = [];
        $toolData = [];

        if (str_contains($q, 'defect') || str_contains($q, 'pareto') || str_contains($q, 'top') || str_contains($q, 'ত্রুটি')) {
            $toolsUsed[] = 'top_defects_query';
            $toolData['top_defects_7d'] = $this->pareto->topDefects($factoryId, $from, $to, null, 8)->all();
        }

        if (str_contains($q, 'operator') || str_contains($q, 'red') || str_contains($q, 'retrain') || str_contains($q, 'অপারেটর')) {
            $toolsUsed[] = 'repeated_red_operators_query';
            $toolData['repeated_red_operators_7d'] = DailyOperatorSummary::withoutGlobalScopes()
                ->where('factory_id', $factoryId)
                ->whereBetween('summary_date', [$from, $to])
                ->groupBy('operator_id')
                ->selectRaw('operator_id, SUM(red_count) as reds, SUM(yellow_count) as yellows, SUM(inspections_count) as inspections')
                ->havingRaw('SUM(red_count) > 0')
                ->orderByDesc('reds')
                ->limit(10)
                ->get()
                ->map(fn ($r): array => [
                    'operator_ref' => 'OP-'.str_pad((string) $r->operator_id, 4, '0', STR_PAD_LEFT),
                    'reds' => (int) $r->reds,
                    'yellows' => (int) $r->yellows,
                    'inspections' => (int) $r->inspections,
                ])->all();
        }

        if (str_contains($q, 'machine') || str_contains($q, 'maintenance') || str_contains($q, 'downtime') || str_contains($q, 'মেশিন')) {
            $toolsUsed[] = 'maintenance_downtime_query';
            $toolData['maintenance_7d'] = MaintenanceTicket::withoutGlobalScopes()
                ->where('factory_id', $factoryId)
                ->where('reported_at', '>=', now()->subDays(7))
                ->selectRaw('COUNT(*) as ticket_count, AVG(response_time_minutes) as avg_response_min, AVG(repair_time_minutes) as avg_repair_min')
                ->first()?->toArray() ?? [];
        }

        // Always include line performance overview if no specialized tool matched or line/dhu/efficiency asked
        if (empty($toolsUsed) || str_contains($q, 'line') || str_contains($q, 'dhu') || str_contains($q, 'efficiency') || str_contains($q, 'rft')) {
            $toolsUsed[] = 'line_performance_query';
            $toolData['line_performance_7d'] = $this->performance->linePerformance($factoryId, $from, $to)->all();
        }

        $langNote = $locale === 'bn' ? 'Answer in Bangla (বাংলা).' : 'Answer in concise plain English.';
        $systemPrompt = "You are an RMG Quality Analytics Assistant. Answer strictly using the anonymized JSON outputs from predefined factory query tools. Never invent numbers. Never suggest overriding Red lights. {$langNote}";

        $result = $this->ai->safeComplete(
            factoryId: $factoryId,
            feature: AiFeature::ManagerQa,
            systemPrompt: $systemPrompt,
            userPrompt: $question,
            contextPayload: $toolData,
            userId: $user->id,
        );

        // Graceful fallback summary if external AI provider is offline/disabled
        $answer = $result['ok']
            ? $result['content']
            : $this->deterministicFallbackAnswer($toolData, $result['content']);

        return AiQaConversation::withoutGlobalScopes()->create([
            'factory_id' => $factoryId,
            'user_id' => $user->id,
            'question' => $question,
            'tool_calls_used' => $toolsUsed,
            'answer' => $answer,
            'locale' => $locale,
            'ai_call_log_id' => $result['log']->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $toolData
     */
    private function deterministicFallbackAnswer(array $toolData, string $statusNotice): string
    {
        $parts = [$statusNotice, '', 'Direct Factory Data (7-day window):'];

        if (! empty($toolData['line_performance_7d'])) {
            foreach (array_slice($toolData['line_performance_7d'], 0, 4) as $line) {
                $parts[] = sprintf(
                    '- %s: Red=%d, Yellow=%d, Green=%d, DHU=%.2f, RFT=%.1f%%, Eff=%.1f%%',
                    $line['line_code'],
                    $line['red_count'],
                    $line['yellow_count'],
                    $line['green_count'],
                    $line['dhu'],
                    $line['rft_pct'],
                    $line['efficiency_pct']
                );
            }
        }

        if (! empty($toolData['top_defects_7d'])) {
            $top = array_slice($toolData['top_defects_7d'], 0, 3);
            $parts[] = 'Top Defects: '.implode(', ', array_map(fn ($d) => "{$d['code']} ({$d['count']})", $top));
        }

        return implode("\n", $parts);
    }
}
