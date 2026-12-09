<?php

namespace App\Contracts;

use App\DTOs\AiResponseDto;

interface AiProvider
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function complete(string $systemPrompt, string $userPrompt, array $options = []): AiResponseDto;

    public function analyzeImage(
        string $systemPrompt,
        string $userPrompt,
        string $imageBase64,
        string $mimeType,
    ): AiResponseDto;

    public function providerName(): string;

    public function modelName(): string;

    public function isConfigured(): bool;
}
