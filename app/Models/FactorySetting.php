<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;

class FactorySetting extends Model
{
    use BelongsToFactory;

    protected $fillable = ['factory_id', 'key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }
}
