<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HourlyLineSummary extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'summary_date',
        'hour_slot',
        'inline_green',
        'inline_yellow',
        'inline_red',
        'endline_pass',
        'endline_alter',
        'endline_reject',
        'endline_defects',
        'target_qty',
        'actual_qty',
        'dhu',
    ];

    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'dhu' => 'decimal:2',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }
}
