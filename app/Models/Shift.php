<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use BelongsToFactory;

    protected $fillable = ['factory_id', 'name', 'start_time', 'end_time', 'break_minutes', 'working_hours', 'is_default'];

    protected function casts(): array
    {
        return [
            'working_hours' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
