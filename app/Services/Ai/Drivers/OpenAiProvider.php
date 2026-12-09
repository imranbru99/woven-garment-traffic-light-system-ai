<?php

namespace App\Services\Ai\Drivers;

use App\Contracts\AiProvider;
use App\DTOs\AiResponseDto;
use Illuminate\Support\Facades\Http;
use Throwable;

class OpenAiProvider implements AiProvider
{
    public function complete(string $systemPrompt, string $userPrompt, array $options = []): AiResponseDto
    {
        $cfg = config('ai.drivers.openai', []);
        $apiKey = (string) ($cfg['api_key'] ?? '');
        $model = (string) ($options['model'] ?? $cfg['model'] ?? 'gpt-4o-mini');

        if ($apiKey === '') {
            return new AiResponseDto('', 'openai', $model, 0, 0, 0.0, 0, false, 'OPENAI_API_KEY is missing.');
        }

        $start = microtime(true);

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) ($cfg['timeout'] ?? 30))
                ->post(rtrim((string) ($cfg['base_url'] ?? 'https://api.openai.com/v1'), '/').'/chat/completions', [
                    'model' => $model,
                    'temperature' => (float) ($options['temperature'] ?? 0.2),
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            $latency = (int) round((microtime(true) - $start) * 1000);

            if (! $response->successful()) {
                return new AiResponseDto('', 'openai', $model, 0, 0, 0.0, $latency, false, 'HTTP '.$response->status());
            }

            $json = $response->json();
            $content = (string) data_get($json, 'choices.0.message.content', '');
            $promptTokens = (int) data_get($json, 'usage.prompt_tokens', 0);
            $completionTokens = (int) data_get($json, 'usage.completion_tokens', 0);
            $cost = $this->estimateCost($promptTokens, $completionTokens, $cfg);

            return new AiResponseDto($content, 'openai', $model, $promptTokens, $completionTokens, $cost, $latency, true);
        } catch (Throwable $e) {
            return new AiResponseDto('', 'openai', $model, 0, 0, 0.0, (int) round((microtime(true) - $start) * 1000), false, $e->getMessage());
        }
    }

    public function analyzeImage(string $systemPrompt, string $userPrompt, string $imageBase64, string $mimeType): AiResponseDto
    {
        $cfg = config('ai.drivers.openai', []);
        $apiKey = (string) ($cfg['api_key'] ?? '');
        $model = (string) ($cfg['vision_model'] ?? 'gpt-4o-mini');

        if ($apiKey === '') {
            return new AiResponseDto('', 'openai', $model, 0, 0, 0.0, 0, false, 'OPENAI_API_KEY is missing.');
        }

        $start = microtime(true);

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) ($cfg['timeout'] ?? 30))
                ->post(rtrim((string) ($cfg['base_url'] ?? 'https://api.openai.com/v1'), '/').'/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.1,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $userPrompt],
                                ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$imageBase64}"]],
                            ],
                        ],
                    ],
                ]);

            $latency = (int) round((microtime(true) - $start) * 1000);
            if (! $response->successful()) {
                return new AiResponseDto('', 'openai', $model, 0, 0, 0.0, $latency, false, 'HTTP '.$response->status());
            }

            $json = $response->json();
            $content = (string) data_get($json, 'choices.0.message.content', '');
            $promptTokens = (int) data_get($json, 'usage.prompt_tokens', 0);
            $completionTokens = (int) data_get($json, 'usage.completion_tokens', 0);

            return new AiResponseDto($content, 'openai', $model, $promptTokens, $completionTokens, $this->estimateCost($promptTokens, $completionTokens, $cfg), $latency, true);
        } catch (Throwable $e) {
            return new AiResponseDto('', 'openai', $model, 0, 0, 0.0, (int) round((microtime(true) - $start) * 1000), false, $e->getMessage());
        }
    }

    public function providerName(): string
    {
        return 'openai';
    }

    public function modelName(): string
    {
        return (string) config('ai.drivers.openai.model', 'gpt-4o-mini');
    }

    public function isConfigured(): bool
    {
        return ! empty(config('ai.drivers.openai.api_key'));
    }

    private function estimateCost(int $promptTokens, int $completionTokens, array $cfg): float
    {
        $inRate = (float) ($cfg['input_cost_per_1m'] ?? 0.15);
        $outRate = (float) ($cfg['output_cost_per_1m'] ?? 0.60);

        return round((($promptTokens / 1_000_000) * $inRate) + (($completionTokens / 1_000_000) * $outRate), 6);
    }
}
