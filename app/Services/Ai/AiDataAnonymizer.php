<?php

namespace App\Services\Ai;

use App\Models\Operator;

/**
 * Strips operator PII (names, phones, emails) before any data leaves the server to an external AI provider.
 */
class AiDataAnonymizer
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $knownOperatorNames
     * @return array<string, mixed>
     */
    public function sanitizePayload(array $payload, array $knownOperatorNames = []): array
    {
        $blockedKeys = ['operator_name', 'name', 'employee_name', 'phone', 'email'];
        $sanitized = [];

        foreach ($payload as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, $blockedKeys, true) && isset($payload['operator_id'])) {
                $sanitized[$key] = 'OP-'.str_pad((string) $payload['operator_id'], 4, '0', STR_PAD_LEFT);
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizePayload($value, $knownOperatorNames);
            } elseif (is_string($value)) {
                $sanitized[$key] = $this->scrubText($value, $knownOperatorNames);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * @param  list<string>  $knownOperatorNames
     */
    public function scrubText(string $text, array $knownOperatorNames = []): string
    {
        $cleaned = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[REDACTED_EMAIL]', $text) ?? $text;
        $cleaned = preg_replace('/\+?\d[\d\s\-]{8,15}\d/', '[REDACTED_PHONE]', $cleaned) ?? $cleaned;

        foreach ($knownOperatorNames as $name) {
            $trimmed = trim($name);
            if (mb_strlen($trimmed) >= 3) {
                $cleaned = str_ireplace($trimmed, '[OPERATOR]', $cleaned);
            }
        }

        return $cleaned;
    }

    /**
     * @return list<string>
     */
    public function factoryOperatorNames(int $factoryId): array
    {
        return Operator::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->pluck('name')
            ->filter()
            ->values()
            ->all();
    }
}
