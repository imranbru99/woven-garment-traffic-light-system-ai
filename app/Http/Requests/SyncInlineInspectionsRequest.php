<?php

namespace App\Http\Requests;

use App\Enums\InspectionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncInlineInspectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inline.create') ?? false;
    }

    public function rules(): array
    {
        $maxBatch = (int) config('tls.offline_sync.max_batch_size', 200);

        return [
            'inspections' => ['required', 'array', 'min:1', "max:{$maxBatch}"],
            'inspections.*.client_uuid' => ['required', 'uuid'],
            'inspections.*.workstation_id' => ['required', 'integer'],
            'inspections.*.operator_id' => ['required', 'integer'],
            'inspections.*.inspection_type' => ['nullable', Rule::enum(InspectionType::class)],
            'inspections.*.checked_pieces' => ['required', 'integer', 'min:1', 'max:500'],
            'inspections.*.defective_pieces' => ['required', 'integer', 'min:0'],
            'inspections.*.defects' => ['nullable', 'array'],
            'inspections.*.defects.*.defect_type_id' => ['required_with:inspections.*.defects', 'integer'],
            'inspections.*.defects.*.count' => ['nullable', 'integer', 'min:1'],
            'inspections.*.bundle_no' => ['nullable', 'string', 'max:64'],
            'inspections.*.held_bundles' => ['nullable', 'array'],
            'inspections.*.notes' => ['nullable', 'string', 'max:1000'],
            'inspections.*.client_created_at' => ['nullable', 'date'],
            'inspections.*.device_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
