<?php

namespace App\Http\Requests;

use App\Enums\InspectionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInlineInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inline.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'client_uuid' => ['nullable', 'uuid'],
            'workstation_id' => ['required', 'integer', 'exists:workstations,id'],
            'operator_id' => ['required', 'integer', 'exists:operators,id'],
            'machine_id' => ['nullable', 'integer', 'exists:machines,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'style_id' => ['nullable', 'integer', 'exists:styles,id'],
            'operation_bulletin_id' => ['nullable', 'integer', 'exists:operation_bulletins,id'],
            'inspection_type' => ['nullable', Rule::enum(InspectionType::class)],
            'checked_pieces' => ['required', 'integer', 'min:1', 'max:500'],
            'defective_pieces' => ['required', 'integer', 'min:0', 'lte:checked_pieces'],
            'defects' => ['nullable', 'array', 'max:50'],
            'defects.*.defect_type_id' => ['required_with:defects', 'integer', 'exists:defect_types,id'],
            'defects.*.count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'defects.*.remarks' => ['nullable', 'string', 'max:255'],
            'bundle_no' => ['nullable', 'string', 'max:64'],
            'held_bundles' => ['nullable', 'array', 'max:20'],
            'held_bundles.*' => ['string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'client_created_at' => ['nullable', 'date'],
            'device_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
