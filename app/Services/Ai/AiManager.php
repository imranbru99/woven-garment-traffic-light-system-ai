<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\DTOs\AiResponseDto;
use App\Enums\AiFeature;
use App\Models\AiCallLog;
use App\Models\InlineInspection;
use App\Services\Ai\Drivers\GeminiProvider;
use App\Services\Ai\Drivers\NullAiProvider;
use App\Services\Ai\Drivers\OpenAiProvider;
use Illuminate\Support\Facades\DB;

class AiManager
{
    public function __construct(
        private readonly AiBudgetGuard $budgetGuard,
        private readonly AiDataAnonymizer $anonymizer,
    ) {}

    public function driver(?string $name = null): AiProvider
    {
        if (! config('ai.enabled', true)) {
            return new NullAiProvider;
        }

        $driver = $name ?? (string) config('ai.driver', 'null');

        return match ($driver) {
            'openai' => new OpenAiProvider,
            'gemini' => new GeminiProvider,
            default => new NullAiProvider,
        };
    }

    public function hasSufficientHistory(int $factoryId, ?int $lineId = null): bool
    {
        $minInspections = (int) config('ai.min_history.inspections', 15);
        $minDays = (int) config('ai.min_history.days', 3);

        $query = InlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->when($lineId, fn ($q) => $q->where('line_id', $lineId));

        $count = (clone $query)->count();
        if ($count < $minInspections) {
            return false;
        }

        $distinctDays = (clone $query)
            ->selectRaw('COUNT(DISTINCT DATE(created_at)) as d')
            ->value('d');

        return (int) $distinctDays >= $minDays;
    }

    /**
     * Safely execute an AI prompt with budget check, PII anonymization, and call logging.
     *
     * @param  array<string, mixed>  $contextPayload
     * @return array{ok: bool, content: string, status: string, log: AiCallLog}
     */
    public function safeComplete(
        int $factoryId,
        AiFeature $feature,
        string $systemPrompt,
        string $userPrompt,
        array $contextPayload = [],
        ?int $userId = null,
    ): array {
        if (! $this->budgetGuard->hasRemainingBudget($factoryId)) {
            $log = $this->budgetGuard->logBlocked($factoryId, $feature, 'budget_exceeded', 'Monthly AI budget exceeded', $userId);

            return [
                'ok' => false,
                'content' => __('tls.ai.budget_exceeded'),
                'status' => 'budget_exceeded',
                'log' => $log,
            ];
        }

        $operatorNames = $this->anonymizer->factoryOperatorNames($factoryId);
        $sanitizedContext = $this->anonymizer->sanitizePayload($contextPayload, $operatorNames);
        $scrubbedPrompt = $this->anonymizer->scrubText($userPrompt, $operatorNames);

        $fullPrompt = $scrubbedPrompt;
        if (! empty($sanitizedContext)) {
            $fullPrompt .= "\n\nAnonymized Factory Data (JSON):\n".json_encode($sanitizedContext, JSON_PRETTY_PRINT);
        }

        $provider = $this->driver();
        $response = $provider->complete($systemPrompt, $fullPrompt);
        $log = $this->budgetGuard->logCall($factoryId, $feature, $response, $userId);

        if (! $response->successful) {
            return [
                'ok' => false,
                'content' => __('tls.ai.unavailable'),
                'status' => 'failed',
                'log' => $log,
            ];
        }

        return [
            'ok' => true,
            'content' => $response->content,
            'status' => 'success',
            'log' => $log,
        ];
    }

    public function anonymizer(): AiDataAnonymizer
    {
        return $this->anonymizer;
    }

    public function budgetGuard(): AiBudgetGuard
    {
        return $this->budgetGuard;
    }
}
