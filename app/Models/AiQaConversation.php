<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiQaConversation extends Model
{
    use BelongsToFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'factory_id',
        'user_id',
        'question',
        'tool_calls_used',
        'answer',
        'locale',
        'ai_call_log_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tool_calls_used' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
