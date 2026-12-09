<?php

namespace App\Models;

use App\Enums\EndlineResult;
use App\Models\Concerns\BelongsToFactory;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EndlineInspection extends Model
{
    use BelongsToFactory;
    use HasUuids;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'factory_id',
        'line_id',
        'order_id',
        'style_id',
        'order_color_id',
        'order_size_id',
        'inspector_id',
        'garment_barcode',
        'result',
        'is_recheck',
        'defect_count',
        'notes',
        'inspected_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => EndlineResult::class,
            'is_recheck' => 'boolean',
            'inspected_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(OrderColor::class, 'order_color_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(OrderSize::class, 'order_size_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(EndlineInspectionDefect::class);
    }
}
