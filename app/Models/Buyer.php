<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buyer extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = ['factory_id', 'code', 'name', 'country', 'aql_standard', 'contact_info', 'is_active'];

    protected function casts(): array
    {
        return [
            'contact_info' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function styles(): HasMany
    {
        return $this->hasMany(Style::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tlsRules(): HasMany
    {
        return $this->hasMany(TlsRule::class);
    }
}
