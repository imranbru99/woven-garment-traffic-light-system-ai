<?php

namespace App\Models;

use App\Enums\CorrectiveActionStatus;
use App\Enums\RootCauseCategory;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrectiveAction extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'alert_id',
        'inline_inspection_id',
        'workstation_id',
        'operator_id',
        'root_cause_category',
        'root_cause_notes',
        'action_taken',
        'suggested_by_ai',
        'requires_retraining',
        'requires_machine_check',
        'status',
        'created_by',
        'verified_by_inspection_id',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'root_cause_category' => RootCauseCategory::class,
            'status' => CorrectiveActionStatus::class,
            'suggested_by_ai' => 'boolean',
            'requires_retraining' => 'boolean',
            'requires_machine_check' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class);
    }

    public function inlineInspection(): BelongsTo
    {
        return $this->belongsTo(InlineInspection::class);
    }

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifiedByInspection(): BelongsTo
    {
        return $this->belongsTo(InlineInspection::class, 'verified_by_inspection_id');
    }
}
