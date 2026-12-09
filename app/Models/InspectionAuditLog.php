<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InspectionAuditLog extends Model
{
    use BelongsToFactory;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'factory_id',
        'auditable_type',
        'auditable_id',
        'action',
        'actor_id',
        'reason',
        'payload',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
