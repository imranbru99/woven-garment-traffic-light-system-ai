<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationBulletin extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'style_id',
        'operation_code',
        'name',
        'name_bn',
        'sequence_no',
        'machine_type',
        'smv',
        'is_critical_operation',
    ];

    protected function casts(): array
    {
        return [
            'smv' => 'decimal:2',
            'is_critical_operation' => 'boolean',
        ];
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return ($locale === 'bn' && ! empty($this->name_bn)) ? $this->name_bn : $this->name;
    }
}
