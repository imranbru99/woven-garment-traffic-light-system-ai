<?php

namespace App\Models;

use App\Enums\HardwareTransportType;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HardwareDevice extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'workstation_id',
        'device_uid',
        'name',
        'firmware_version',
        'transport',
        'api_token_hash',
        'current_light_color',
        'buzzer_active',
        'last_heartbeat_at',
        'is_online',
        'offline_alerted_at',
        'metadata',
    ];

    protected $hidden = ['api_token_hash'];

    protected function casts(): array
    {
        return [
            'transport' => HardwareTransportType::class,
            'buzzer_active' => 'boolean',
            'is_online' => 'boolean',
            'last_heartbeat_at' => 'datetime',
            'offline_alerted_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public static function generateToken(): string
    {
        return 'tls_hw_'.Str::random(40);
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function matchesToken(string $plainToken): bool
    {
        return hash_equals($this->api_token_hash, self::hashToken($plainToken));
    }

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(HardwareDeviceLog::class);
    }
}
