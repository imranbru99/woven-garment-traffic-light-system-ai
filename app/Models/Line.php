<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Line extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'floor_id',
        'code',
        'name',
        'line_chief_id',
        'supervisor_id',
        'layout_columns',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function lineChief(): BelongsTo
    {
        return $this->belongsTo(User::class, 'line_chief_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function workstations(): HasMany
    {
        return $this->hasMany(Workstation::class)->orderBy('sequence_no');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LineAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(LineAssignment::class)->where('status', 'active')->latestOfMany('assigned_date');
    }

    public function inlineInspections(): HasMany
    {
        return $this->hasMany(InlineInspection::class);
    }

    public function endlineInspections(): HasMany
    {
        return $this->hasMany(EndlineInspection::class);
    }

    public function hourlyProductionLogs(): HasMany
    {
        return $this->hasMany(HourlyProductionLog::class);
    }

    public function stoppages(): HasMany
    {
        return $this->hasMany(LineStoppage::class);
    }
}
