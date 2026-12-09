<?php

namespace App\Services\Ai\Drivers;

use App\Contracts\AiProvider;
use App\DTOs\AiResponseDto;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiProvider implements AiProvider
{
    public function complete(string $systemPrompt, string $userPrompt, array $options = []): AiResponseDto
    {
        $cfg = config('ai.drivers.gemini', []);
        $apiKey = (string) ($cfg['api_key'] ?? '');
        $model = (string) ($options['model'] ?? $cfg['model'] ?? 'gemini-2.5-flash');

        if ($apiKey === '') {
            return new AiResponseDto('', 'gemini', $model, 0, 0, 0.0, 0, false, 'GEMINI_API_KEY is missing.');
        }

        $start = microtime(true);
        $endpoint = rtrim((string) ($cfg['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/')
            ."/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout((int) ($cfg['timeout'] ?? 30))->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
                ],
                'generationConfig' => [
                    'temperature' => (float) ($options['temperature'] ?? 0.2),
                ],
            ]);

            $latency = (int) round((microtime(true) - $start) * 1000);
            if (! $response->successful()) {
                return new AiResponseDto('', 'gemini', $model, 0, 0, 0.0, $latency, false, 'HTTP '.$response->status());
            }

            $json = $response->json();
            $content = (string) data_get($json, 'candidates.0.content.parts.0.text', '');
            $promptTokens = (int) data_get($json, 'usageMetadata.promptTokenCount', 0);
            $completionTokens = (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0);

            return new AiResponseDto($content, 'gemini', $model, $promptTokens, $completionTokens, $this->estimateCost($promptTokens, $completionTokens, $cfg), $latency, true);
        } catch (Throwable $e) {
            return new AiResponseDto('', 'gemini', $model, 0, 0, 0.0, (int) round((microtime(true) - $start) * 1000), false, $e->getMessage());
        }
    }

    public function analyzeImage(string $systemPrompt, string $userPrompt, string $imageBase64, string $mimeType): AiResponseDto
    {
        $cfg = config('ai.drivers.gemini', []);
        $apiKey = (string) ($cfg['api_key'] ?? '');
        $model = (string) ($cfg['vision_model'] ?? 'gemini-2.5-flash');

        if ($apiKey === '') {
            return new AiResponseDto('', 'gemini', $model, 0, 0, 0.0, 0, false, 'GEMINI_API_KEY is missing.');
        }

        $start = microtime(true);
        $endpoint = rtrim((string) ($cfg['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/')
            ."/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout((int) ($cfg['timeout'] ?? 30))->post($endpoint, [
                'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $userPrompt],
                            ['inlineData' => ['mimeType' => $mimeType, 'data' => $imageBase64]],
                        ],
                    ],
                ],
            ]);

            $latency = (int) round((microtime(true) - $start) * 1000);
            if (! $response->successful()) {
                return new AiResponseDto('', 'gemini', $model, 0, 0, 0.0, $latency, false, 'HTTP '.$response->status());
            }

            $json = $response->json();
            $content = (string) data_get($json, 'candidates.0.content.parts.0.text', '');
            $promptTokens = (int) data_get($json, 'usageMetadata.promptTokenCount', 0);
            $completionTokens = (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0);

            return new AiResponseDto($content, 'gemini', $model, $promptTokens, $completionTokens, $this->estimateCost($promptTokens, $completionTokens, $cfg), $latency, true);
        } catch (Throwable $e) {
            return new AiResponseDto('', 'gemini', $model, 0, 0, 0.0, (int) round((microtime(true) - $start) * 1000), false, $e->getMessage());
        }
    }

    public function providerName(): string
    {
        return 'gemini';
    }

    public function modelName(): string
    {
        return (string) config('ai.drivers.gemini.model', 'gemini-2.5-flash');
    }

    public function isConfigured(): bool
    {
        return ! empty(config('ai.drivers.gemini.api_key'));
    }

    private function estimateCost(int $promptTokens, int $completionTokens, array $cfg): float
    {
        $inRate = (float) ($cfg['input_cost_per_1m'] ?? 0.15);
        $outRate = (float) ($cfg['output_cost_per_1m'] ?? 0.60);

        return round((($promptTokens / 1_000_000) * $inRate) + (($completionTokens / 1_000_000) * $outRate), 6);
    }
}
