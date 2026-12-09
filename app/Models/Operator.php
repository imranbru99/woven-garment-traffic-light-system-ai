<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Operator extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'employee_code',
        'qr_token',
        'name',
        'grade',
        'skill_matrix',
        'joined_at',
        'default_line_id',
        'status',
        'retraining_recommended',
    ];

    protected function casts(): array
    {
        return [
            'skill_matrix' => 'array',
            'joined_at' => 'date',
            'retraining_recommended' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Operator $operator): void {
            if (empty($operator->qr_token)) {
                $operator->qr_token = 'OP-'.strtoupper(Str::random(12));
            }
        });
    }

    public function defaultLine(): BelongsTo
    {
        return $this->belongsTo(Line::class, 'default_line_id');
    }

    public function workstation(): HasOne
    {
        return $this->hasOne(Workstation::class, 'current_operator_id');
    }

    public function inlineInspections(): HasMany
    {
        return $this->hasMany(InlineInspection::class);
    }

    public function dailySummaries(): HasMany
    {
        return $this->hasMany(DailyOperatorSummary::class);
    }
}
