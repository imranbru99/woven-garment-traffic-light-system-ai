<?php

namespace App\Services\Ai\Drivers;

use App\Contracts\AiProvider;
use App\DTOs\AiResponseDto;

class NullAiProvider implements AiProvider
{
    public function complete(string $systemPrompt, string $userPrompt, array $options = []): AiResponseDto
    {
        return new AiResponseDto(
            content: __('tls.ai.unavailable'),
            provider: 'null',
            model: 'none',
            promptTokens: 0,
            completionTokens: 0,
            estimatedCostUsd: 0.0,
            latencyMs: 0,
            successful: false,
            errorMessage: 'AI provider is not configured or disabled.',
        );
    }

    public function analyzeImage(string $systemPrompt, string $userPrompt, string $imageBase64, string $mimeType): AiResponseDto
    {
        return $this->complete($systemPrompt, $userPrompt);
    }

    public function providerName(): string
    {
        return 'null';
    }

    public function modelName(): string
    {
        return 'none';
    }

    public function isConfigured(): bool
    {
        return false;
    }
}
