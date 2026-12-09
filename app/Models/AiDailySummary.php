<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDailySummary extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'summary_date',
        'locale',
        'content',
        'metrics_snapshot',
        'ai_call_log_id',
    ];

    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'metrics_snapshot' => 'array',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function callLog(): BelongsTo
    {
        return $this->belongsTo(AiCallLog::class, 'ai_call_log_id');
    }
}
