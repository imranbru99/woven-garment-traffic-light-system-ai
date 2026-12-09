<?php

namespace App\Models;

use App\Enums\GarmentType;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Style extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'buyer_id',
        'style_no',
        'name',
        'garment_type',
        'smv',
        'season',
        'sketch_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'garment_type' => GarmentType::class,
            'smv' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function operationBulletins(): HasMany
    {
        return $this->hasMany(OperationBulletin::class)->orderBy('sequence_no');
    }

    public function tlsRules(): HasMany
    {
        return $this->hasMany(TlsRule::class);
    }
}
