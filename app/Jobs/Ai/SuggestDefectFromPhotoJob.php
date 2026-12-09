<?php

namespace App\Jobs\Ai;

use App\Enums\AiFeature;
use App\Models\DefectType;
use App\Models\InspectionPhoto;
use App\Services\Ai\AiManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Optional (OFF by default) photo defect suggestion.
 * Suggests a defect code for human QC inspector confirmation; NEVER changes Traffic Light colour.
 */
class SuggestDefectFromPhotoJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $photoId)
    {
        $this->onQueue((string) config('ai.queue', 'ai'));
    }

    public function handle(AiManager $ai): void
    {
        $photo = InspectionPhoto::withoutGlobalScopes()->find($this->photoId);
        if (! $photo) {
            return;
        }

        if (! $ai->budgetGuard()->hasRemainingBudget((int) $photo->factory_id)) {
            $ai->budgetGuard()->logBlocked((int) $photo->factory_id, AiFeature::DefectVision, 'budget_exceeded', 'Monthly AI budget exceeded');

            return;
        }

        if (! Storage::disk($photo->disk)->exists($photo->path)) {
            return;
        }

        $defects = DefectType::withoutGlobalScopes()
            ->where('factory_id', $photo->factory_id)
            ->where('is_active', true)
            ->get(['id', 'code', 'name']);

        if ($defects->isEmpty()) {
            return;
        }

        $catalog = $defects->map(fn ($d) => "{$d->code}: {$d->name}")->implode(', ');
        $bytes = Storage::disk($photo->disk)->get($photo->path);
        $response = $ai->driver()->analyzeImage(
            systemPrompt: 'Identify the single most likely woven garment defect code from the provided catalog. Reply with ONLY the defect code, or NONE.',
            userPrompt: "Catalog: {$catalog}",
            imageBase64: base64_encode($bytes),
            mimeType: $photo->mime_type ?: 'image/jpeg',
        );

        $ai->budgetGuard()->logCall((int) $photo->factory_id, AiFeature::DefectVision, $response, $photo->uploaded_by);

        if (! $response->successful) {
            return;
        }

        $code = trim(strtoupper($response->content));
        $matched = $defects->first(fn ($d) => strtoupper($d->code) === $code);
        if ($matched) {
            $photo->update([
                'ai_suggested_defect_type_id' => $matched->id,
                'ai_suggestion_confirmed' => null, // Awaits inspector confirmation
            ]);
        }
    }
}
