<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HourlyProductionLog extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'order_id',
        'style_id',
        'shift_id',
        'production_date',
        'hour_slot',
        'target_qty',
        'actual_qty',
        'pass_qty',
        'alter_qty',
        'reject_qty',
        'present_operators',
        'working_minutes',
        'smv_earned',
        'efficiency_pct',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'smv_earned' => 'decimal:2',
            'efficiency_pct' => 'decimal:2',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
