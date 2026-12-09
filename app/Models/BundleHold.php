<?php

namespace App\Models;

use App\Enums\BundleHoldStatus;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BundleHold extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'inline_inspection_id',
        'line_id',
        'workstation_id',
        'bundle_numbers',
        'quantity_held',
        'status',
        'released_by_inspection_id',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'bundle_numbers' => 'array',
            'status' => BundleHoldStatus::class,
            'released_at' => 'datetime',
        ];
    }

    public function inlineInspection(): BelongsTo
    {
        return $this->belongsTo(InlineInspection::class);
    }

    public function releasedByInspection(): BelongsTo
    {
        return $this->belongsTo(InlineInspection::class, 'released_by_inspection_id');
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class);
    }
}
