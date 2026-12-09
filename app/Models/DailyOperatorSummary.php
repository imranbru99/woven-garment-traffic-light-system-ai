<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyOperatorSummary extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'operator_id',
        'line_id',
        'summary_date',
        'inspections_count',
        'green_count',
        'yellow_count',
        'red_count',
        'checked_pieces',
        'defective_pieces',
        'defect_rate_pct',
        'risk_score',
    ];

    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'defect_rate_pct' => 'decimal:2',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }
}
