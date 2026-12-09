<?php

namespace App\Models;

use App\Enums\DefectCategory;
use App\Enums\DefectSeverity;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DefectType extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'code',
        'name',
        'name_bn',
        'category',
        'severity',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category' => DefectCategory::class,
            'severity' => DefectSeverity::class,
            'is_active' => 'boolean',
        ];
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return ($locale === 'bn' && ! empty($this->name_bn)) ? $this->name_bn : $this->name;
    }
}
