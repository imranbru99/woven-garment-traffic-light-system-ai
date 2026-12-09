<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'buyer_id',
        'style_id',
        'po_number',
        'total_qty',
        'shipment_date',
        'status',
    ];

    protected function casts(): array
    {
        return ['shipment_date' => 'date'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function colors(): HasMany
    {
        return $this->hasMany(OrderColor::class);
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(OrderSize::class)->orderBy('sort_order');
    }

    public function quantities(): HasMany
    {
        return $this->hasMany(OrderQuantity::class);
    }
}
