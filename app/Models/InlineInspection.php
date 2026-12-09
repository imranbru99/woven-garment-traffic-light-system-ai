<?php

namespace App\Models;

use App\Enums\InspectionType;
use App\Enums\TrafficLightStatus;
use App\Models\Concerns\BelongsToFactory;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class InlineInspection extends Model
{
    use BelongsToFactory;
    use HasUuids;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'factory_id',
        'line_id',
        'workstation_id',
        'operator_id',
        'machine_id',
        'order_id',
        'style_id',
        'operation_bulletin_id',
        'inspector_id',
        'tls_rule_id',
        'inspection_type',
        'round_number',
        'sample_size',
        'checked_pieces',
        'defective_pieces',
        'has_critical_defect',
        'previous_status',
        'computed_status',
        'next_due_at',
        'bundle_no',
        'held_bundles',
        'notes',
        'client_created_at',
        'synced_at',
        'device_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'inspection_type' => InspectionType::class,
            'previous_status' => TrafficLightStatus::class,
            'computed_status' => TrafficLightStatus::class,
            'has_critical_defect' => 'boolean',
            'held_bundles' => 'array',
            'next_due_at' => 'datetime',
            'client_created_at' => 'datetime',
            'synced_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function operationBulletin(): BelongsTo
    {
        return $this->belongsTo(OperationBulletin::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function tlsRule(): BelongsTo
    {
        return $this->belongsTo(TlsRule::class);
    }

    public function defects(): HasMany
    {
        return $this->hasMany(InlineInspectionDefect::class);
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(InspectionPhoto::class, 'inspectable');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(InspectionAuditLog::class, 'auditable');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function correctiveActions(): HasMany
    {
        return $this->hasMany(CorrectiveAction::class);
    }

    public function bundleHolds(): HasMany
    {
        return $this->hasMany(BundleHold::class);
    }
}
