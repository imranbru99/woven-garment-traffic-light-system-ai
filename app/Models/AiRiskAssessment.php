<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRiskAssessment extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'target_type',
        'target_id',
        'line_id',
        'assessment_date',
        'risk_score',
        'risk_level',
        'reasons',
        'ai_call_log_id',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'reasons' => 'array',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }
}
