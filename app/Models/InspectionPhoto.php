<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InspectionPhoto extends Model
{
    use BelongsToFactory;
    use HasUuids;

    public const UPDATED_AT = null;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'factory_id',
        'inspectable_type',
        'inspectable_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'ai_suggested_defect_type_id',
        'ai_suggestion_confirmed',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_suggestion_confirmed' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function inspectable(): MorphTo
    {
        return $this->morphTo();
    }

    public function suggestedDefectType(): BelongsTo
    {
        return $this->belongsTo(DefectType::class, 'ai_suggested_defect_type_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
