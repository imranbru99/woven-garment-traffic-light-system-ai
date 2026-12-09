<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderSize extends Model
{
    use BelongsToFactory;

    protected $fillable = ['factory_id', 'order_id', 'name', 'sort_order'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
