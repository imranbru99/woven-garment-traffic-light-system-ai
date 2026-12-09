<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\VisionInferenceEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reserved future API endpoint for real-time camera defect detection pipelines.
 * Real-time camera vision is out of scope for v1; events are stored for future integration
 * and NEVER automatically decide or override the Traffic Light colour.
 */
class VisionWebhookController extends Controller
{
    public function ingest(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'workstation_id' => ['nullable', 'integer', 'exists:workstations,id'],
            'camera_device_id' => ['required', 'string', 'max:80'],
            'detections' => ['required', 'array'],
            'captured_at' => ['nullable', 'date'],
        ]);

        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));
        abort_unless($user->canAccessFactory($factoryId), 403);

        $event = VisionInferenceEvent::withoutGlobalScopes()->create([
            'factory_id' => $factoryId,
            'workstation_id' => $validated['workstation_id'] ?? null,
            'camera_device_id' => $validated['camera_device_id'],
            'payload' => $validated,
            'status' => 'received',
        ]);

        return response()->json([
            'event_id' => $event->id,
            'status' => 'received',
            'note' => 'Camera event logged. Deterministic inline QC rules govern Traffic Light status.',
        ], 202);
    }
}
