<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Enums\CorrectiveActionStatus;
use App\Models\CorrectiveAction;
use App\Models\InlineInspection;

class CapaSuggestionService
{
    public function __construct(private readonly AiManager $ai) {}

    /**
     * Suggest root cause and corrective actions based on past verified factory CAPAs.
     *
     * @return array{ok: bool, suggestion: string, based_on_count: int}
     */
    public function suggestForInspection(InlineInspection $inspection, ?int $userId = null): array
    {
        $inspection->loadMissing(['defects.defectType', 'operationBulletin']);

        $pastCapas = CorrectiveAction::withoutGlobalScopes()
            ->where('factory_id', $inspection->factory_id)
            ->whereIn('status', [CorrectiveActionStatus::Verified->value, CorrectiveActionStatus::Implemented->value])
            ->latest()
            ->limit(15)
            ->get(['root_cause_category', 'root_cause_notes', 'action_taken', 'requires_retraining', 'requires_machine_check']);

        if ($pastCapas->count() < 3) {
            return [
                'ok' => false,
                'suggestion' => __('tls.ai.not_enough_data'),
                'based_on_count' => $pastCapas->count(),
            ];
        }

        $context = [
            'operation' => $inspection->operationBulletin?->name ?? 'General Sewing',
            'defects' => $inspection->defects->map(fn ($d): array => [
                'code' => $d->defectType?->code,
                'name' => $d->defectType?->name,
                'severity' => $d->severity_snapshot->value,
                'count' => $d->count,
            ])->all(),
            'past_verified_capas' => $pastCapas->map(fn (CorrectiveAction $c): array => [
                'category' => $c->root_cause_category->value,
                'root_cause' => $c->root_cause_notes,
                'action' => $c->action_taken,
                'retraining' => $c->requires_retraining,
                'machine_check' => $c->requires_machine_check,
            ])->all(),
        ];

        $result = $this->ai->safeComplete(
            factoryId: (int) $inspection->factory_id,
            feature: AiFeature::CapaSuggestion,
            systemPrompt: 'You are a woven garment quality engineer. Suggest top 2 likely root causes and step-by-step corrective actions based strictly on the provided anonymized past factory CAPAs. Never advise overriding Red status without re-inspection.',
            userPrompt: 'Recommend root cause and corrective action for this Red inline inspection.',
            contextPayload: $context,
            userId: $userId,
        );

        return [
            'ok' => $result['ok'],
            'suggestion' => $result['content'],
            'based_on_count' => $pastCapas->count(),
        ];
    }
}
