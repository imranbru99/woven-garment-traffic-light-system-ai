<?php

namespace App\DTOs;

final readonly class AiResponseDto
{
    public function __construct(
        public string $content,
        public string $provider,
        public string $model,
        public int $promptTokens,
        public int $completionTokens,
        public float $estimatedCostUsd,
        public int $latencyMs,
        public bool $successful = true,
        public ?string $errorMessage = null,
    ) {}
}
