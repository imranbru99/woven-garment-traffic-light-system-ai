<?php

namespace App\Models;

use App\Enums\AiFeature;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiCallLog extends Model
{
    use BelongsToFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'factory_id',
        'user_id',
        'provider',
        'model',
        'feature',
        'prompt_tokens',
        'completion_tokens',
        'estimated_cost_usd',
        'latency_ms',
        'status',
        'error_message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'feature' => AiFeature::class,
            'estimated_cost_usd' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
