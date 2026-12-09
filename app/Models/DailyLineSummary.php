<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyLineSummary extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'style_id',
        'buyer_id',
        'summary_date',
        'inline_inspections_count',
        'green_count',
        'yellow_count',
        'red_count',
        'total_checked_pieces',
        'total_defective_pieces',
        'endline_checked',
        'endline_pass',
        'endline_alter',
        'endline_reject',
        'endline_defects',
        'dhu',
        'rft_pct',
        'defect_rate_pct',
        'target_qty',
        'actual_qty',
        'efficiency_pct',
        'downtime_minutes',
    ];

    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'dhu' => 'decimal:2',
            'rft_pct' => 'decimal:2',
            'defect_rate_pct' => 'decimal:2',
            'efficiency_pct' => 'decimal:2',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }
}
