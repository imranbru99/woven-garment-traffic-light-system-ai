<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use BelongsToFactory;

    protected $fillable = ['factory_id', 'holiday_date', 'name', 'type'];

    protected function casts(): array
    {
        return ['holiday_date' => 'date'];
    }
}
