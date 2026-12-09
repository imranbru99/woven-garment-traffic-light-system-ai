<?php

namespace App\Models;

use App\Enums\DefectSeverity;
use App\Models\Concerns\BelongsToFactory;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InlineInspectionDefect extends Model
{
    use BelongsToFactory;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'factory_id',
        'inline_inspection_id',
        'defect_type_id',
        'count',
        'severity_snapshot',
        'remarks',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'severity_snapshot' => DefectSeverity::class,
            'created_at' => 'datetime',
        ];
    }

    public function inlineInspection(): BelongsTo
    {
        return $this->belongsTo(InlineInspection::class);
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(DefectType::class);
    }
}
