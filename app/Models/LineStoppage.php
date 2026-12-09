<?php

namespace App\Models;

use App\Enums\StoppageReason;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LineStoppage extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'reason_category',
        'reason_details',
        'started_at',
        'ended_at',
        'duration_minutes',
        'affected_operators',
        'reported_by',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'reason_category' => StoppageReason::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
