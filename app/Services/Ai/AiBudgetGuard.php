<?php

namespace App\Services\Ai;

use App\DTOs\AiResponseDto;
use App\Enums\AiFeature;
use App\Models\AiCallLog;
use App\Models\Factory;

class AiBudgetGuard
{
    public function monthlySpendUsd(int $factoryId): float
    {
        return (float) AiCallLog::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('estimated_cost_usd');
    }

    public function monthlyBudgetUsd(int $factoryId): float
    {
        $factory = Factory::find($factoryId);
        $custom = $factory?->getSetting('ai.monthly_budget_usd');

        return $custom !== null ? (float) $custom : (float) config('ai.monthly_budget_usd', 25.0);
    }

    public function hasRemainingBudget(int $factoryId): bool
    {
        return $this->monthlySpendUsd($factoryId) < $this->monthlyBudgetUsd($factoryId);
    }

    public function logCall(
        int $factoryId,
        AiFeature $feature,
        AiResponseDto $response,
        ?int $userId = null,
        ?string $statusOverride = null,
    ): AiCallLog {
        return AiCallLog::withoutGlobalScopes()->create([
            'factory_id' => $factoryId,
            'user_id' => $userId,
            'provider' => $response->provider,
            'model' => $response->model,
            'feature' => $feature,
            'prompt_tokens' => $response->promptTokens,
            'completion_tokens' => $response->completionTokens,
            'estimated_cost_usd' => $response->estimatedCostUsd,
            'latency_ms' => $response->latencyMs,
            'status' => $statusOverride ?? ($response->successful ? 'success' : 'failed'),
            'error_message' => $response->errorMessage,
        ]);
    }

    public function logBlocked(
        int $factoryId,
        AiFeature $feature,
        string $status,
        string $reason,
        ?int $userId = null,
    ): AiCallLog {
        return AiCallLog::withoutGlobalScopes()->create([
            'factory_id' => $factoryId,
            'user_id' => $userId,
            'provider' => (string) config('ai.driver', 'null'),
            'model' => null,
            'feature' => $feature,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'estimated_cost_usd' => 0,
            'latency_ms' => 0,
            'status' => $status,
            'error_message' => $reason,
        ]);
    }
}
