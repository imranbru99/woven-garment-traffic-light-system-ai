<?php

namespace App\Models;

use App\Enums\DefectSeverity;
use App\Models\Concerns\BelongsToFactory;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EndlineInspectionDefect extends Model
{
    use BelongsToFactory;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'factory_id',
        'endline_inspection_id',
        'defect_type_id',
        'operation_bulletin_id',
        'operator_id',
        'count',
        'severity_snapshot',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'severity_snapshot' => DefectSeverity::class,
            'created_at' => 'datetime',
        ];
    }

    public function endlineInspection(): BelongsTo
    {
        return $this->belongsTo(EndlineInspection::class);
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(DefectType::class);
    }

    public function operationBulletin(): BelongsTo
    {
        return $this->belongsTo(OperationBulletin::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
