<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LineAssignment extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'order_id',
        'style_id',
        'assigned_date',
        'target_per_hour',
        'operators_count',
        'working_hours',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'assigned_date' => 'date',
            'working_hours' => 'decimal:2',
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
}
