<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Inspections\RecordInlineInspectionAction;
use App\Actions\Inspections\SyncOfflineInspectionsAction;
use App\DTOs\InlineInspectionInputDto;
use App\Enums\InspectionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInlineInspectionRequest;
use App\Http\Requests\SyncInlineInspectionsRequest;
use App\Jobs\Ai\SuggestDefectFromPhotoJob;
use App\Models\InlineInspection;
use App\Models\InspectionPhoto;
use App\Models\Workstation;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InlineSyncController extends Controller
{
    public function store(StoreInlineInspectionRequest $request, RecordInlineInspectionAction $action): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $workstation = Workstation::withoutGlobalScopes()->findOrFail($validated['workstation_id']);
        if (! $user->canAccessFactory((int) $workstation->factory_id)) {
            abort(403, 'Cross-factory inspection submission is forbidden.');
        }

        $dto = new InlineInspectionInputDto(
            factoryId: (int) $workstation->factory_id,
            workstationId: (int) $validated['workstation_id'],
            operatorId: (int) $validated['operator_id'],
            inspectorId: (int) $user->id,
            checkedPieces: (int) $validated['checked_pieces'],
            defectivePieces: (int) $validated['defective_pieces'],
            defects: $validated['defects'] ?? [],
            inspectionType: InspectionType::tryFrom((string) ($validated['inspection_type'] ?? 'routine')) ?? InspectionType::Routine,
            machineId: $validated['machine_id'] ?? null,
            orderId: $validated['order_id'] ?? null,
            styleId: $validated['style_id'] ?? null,
            operationBulletinId: $validated['operation_bulletin_id'] ?? null,
            bundleNo: $validated['bundle_no'] ?? null,
            heldBundles: $validated['held_bundles'] ?? [],
            notes: $validated['notes'] ?? null,
            clientUuid: $validated['client_uuid'] ?? null,
            clientCreatedAt: ! empty($validated['client_created_at']) ? CarbonImmutable::parse($validated['client_created_at']) : null,
            deviceId: $validated['device_id'] ?? null,
        );

        $result = $action->execute($dto);

        return response()->json([
            'duplicate' => $result['duplicate'],
            'inspection' => [
                'id' => $result['inspection']->id,
                'workstation_id' => $result['inspection']->workstation_id,
                'computed_status' => $result['inspection']->computed_status->value,
                'hex_color' => $result['inspection']->computed_status->hexColor(),
                'defective_pieces' => $result['inspection']->defective_pieces,
                'checked_pieces' => $result['inspection']->checked_pieces,
                'has_critical_defect' => $result['inspection']->has_critical_defect,
                'next_due_at' => $result['inspection']->next_due_at?->toIso8601String(),
                'blocked_reason' => $result['evaluation']?->blockedReason,
                'is_repeated_red' => $result['evaluation']?->isRepeatedRed ?? false,
                'reasons' => $result['evaluation']?->reasons ?? [],
            ],
        ], $result['duplicate'] ? 200 : 201);
    }

    public function syncBatch(SyncInlineInspectionsRequest $request, SyncOfflineInspectionsAction $syncAction): JsonResponse
    {
        $user = $request->user();
        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));

        if (! $user->canAccessFactory($factoryId)) {
            abort(403, 'Unauthorized factory access.');
        }

        $result = $syncAction->execute($factoryId, (int) $user->id, $request->validated('inspections'));

        return response()->json($result->toArray());
    }

    public function uploadPhoto(Request $request, string $inspectionId): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('inline.create')) {
            abort(403);
        }

        $inspection = InlineInspection::withoutGlobalScopes()->findOrFail($inspectionId);
        if (! $user->canAccessFactory((int) $inspection->factory_id)) {
            abort(403);
        }

        $maxKb = (int) config('tls.offline_sync.max_photo_kb', 5120);
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'client_uuid' => ['nullable', 'uuid'],
        ]);

        $file = $request->file('photo');
        $disk = (string) config('tls.photos.disk', 'local');
        $dir = trim((string) config('tls.photos.directory', 'tls-inspection-photos'), '/').'/factory-'.$inspection->factory_id;
        $path = $file->store($dir, $disk);

        $photo = InspectionPhoto::withoutGlobalScopes()->create([
            'id' => $request->input('client_uuid') ?: (string) Str::uuid(),
            'factory_id' => $inspection->factory_id,
            'inspectable_type' => InlineInspection::class,
            'inspectable_id' => $inspection->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize() ?: 0,
            'uploaded_by' => $user->id,
        ]);

        // Optional AI photo defect suggestion — OFF by default; only runs if explicitly enabled for the factory
        $factory = $inspection->garmentFactory;
        $photoAiEnabled = (bool) ($factory?->getSetting('ai.photo_defect_suggestion_enabled', config('ai.photo_defect_suggestion_enabled', false)) ?? false);
        if ($photoAiEnabled && config('ai.enabled')) {
            SuggestDefectFromPhotoJob::dispatch($photo->id);
        }

        return response()->json([
            'id' => $photo->id,
            'url' => route('photos.show', $photo->id),
            'ai_suggestion_queued' => $photoAiEnabled,
        ], 201);
    }

    public function showPhoto(Request $request, string $photoId): StreamedResponse
    {
        $photo = InspectionPhoto::withoutGlobalScopes()->findOrFail($photoId);
        if (! $request->user()?->canAccessFactory((int) $photo->factory_id)) {
            abort(403);
        }

        abort_unless(Storage::disk($photo->disk)->exists($photo->path), 404);

        return Storage::disk($photo->disk)->response($photo->path, $photo->original_name ?? 'defect-photo.jpg');
    }
}
