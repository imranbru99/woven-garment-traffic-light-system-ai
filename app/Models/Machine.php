<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Machine extends Model
{
    use BelongsToFactory;
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'machine_code',
        'qr_token',
        'machine_type',
        'brand',
        'model',
        'serial_no',
        'status',
        'last_serviced_at',
    ];

    protected function casts(): array
    {
        return ['last_serviced_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Machine $machine): void {
            if (empty($machine->qr_token)) {
                $machine->qr_token = 'MC-'.strtoupper(Str::random(12));
            }
        });
    }

    public function workstation(): HasOne
    {
        return $this->hasOne(Workstation::class);
    }

    public function maintenanceTickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class);
    }
}
