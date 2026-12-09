<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderQuantity extends Model
{
    use BelongsToFactory;

    protected $fillable = ['factory_id', 'order_id', 'order_color_id', 'order_size_id', 'quantity'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(OrderColor::class, 'order_color_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(OrderSize::class, 'order_size_id');
    }
}
