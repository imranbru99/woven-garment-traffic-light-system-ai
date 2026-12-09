<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Factory extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'timezone',
        'default_locale',
        'address',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(Line::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    public function factorySettings(): HasMany
    {
        return $this->hasMany(FactorySetting::class);
    }

    public function tlsRules(): HasMany
    {
        return $this->hasMany(TlsRule::class);
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $record = $this->factorySettings()->where('key', $key)->first();

        return $record ? $record->value : data_get($this->settings, $key, $default);
    }

    public function setSetting(string $key, mixed $value): FactorySetting
    {
        return $this->factorySettings()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }
}
