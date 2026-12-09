<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TlsRule extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'buyer_id',
        'style_id',
        'name',
        'sample_size',
        'yellow_min_defective',
        'red_min_defective',
        'critical_defect_triggers_red',
        'required_rounds_per_day',
        'green_recheck_minutes',
        'yellow_recheck_minutes',
        'red_recheck_minutes',
        'repeated_red_threshold',
        'repeated_red_window_hours',
        'escalation_l1_minutes',
        'escalation_l2_minutes',
        'require_capa_before_red_release',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'critical_defect_triggers_red' => 'boolean',
            'require_capa_before_red_release' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }
}
