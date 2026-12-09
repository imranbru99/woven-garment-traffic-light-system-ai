<?php

namespace App\Models;

use App\Enums\TrafficLightStatus;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Workstation extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'machine_id',
        'current_operator_id',
        'current_operation_id',
        'code',
        'sequence_no',
        'grid_row',
        'grid_col',
        'current_status',
        'last_inspected_at',
        'next_due_at',
        'consecutive_reds',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => TrafficLightStatus::class,
            'last_inspected_at' => 'datetime',
            'next_due_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function currentOperator(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'current_operator_id');
    }

    public function currentOperation(): BelongsTo
    {
        return $this->belongsTo(OperationBulletin::class, 'current_operation_id');
    }

    public function inlineInspections(): HasMany
    {
        return $this->hasMany(InlineInspection::class);
    }

    public function latestInspection(): HasOne
    {
        return $this->hasOne(InlineInspection::class)->latestOfMany('created_at');
    }

    public function hardwareDevice(): HasOne
    {
        return $this->hasOne(HardwareDevice::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function bundleHolds(): HasMany
    {
        return $this->hasMany(BundleHold::class);
    }

    public function isOverdue(): bool
    {
        return $this->next_due_at !== null && $this->next_due_at->isPast();
    }
}
