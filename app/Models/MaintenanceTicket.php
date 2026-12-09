<?php

namespace App\Models;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\Concerns\BelongsToFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MaintenanceTicket extends Model
{
    use BelongsToFactory;

    protected $fillable = [
        'factory_id',
        'line_id',
        'workstation_id',
        'machine_id',
        'inline_inspection_id',
        'alert_id',
        'ticket_no',
        'priority',
        'issue_summary',
        'issue_details',
        'status',
        'reported_by',
        'assigned_to',
        'reported_at',
        'responded_at',
        'resolved_at',
        'response_time_minutes',
        'repair_time_minutes',
        'resolution_notes',
        'parts_used',
    ];

    protected function casts(): array
    {
        return [
            'priority' => MaintenancePriority::class,
            'status' => MaintenanceStatus::class,
            'reported_at' => 'datetime',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MaintenanceTicket $ticket): void {
            if (empty($ticket->ticket_no)) {
                $ticket->ticket_no = 'MT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
            if (empty($ticket->reported_at)) {
                $ticket->reported_at = now();
            }
        });
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(Line::class);
    }

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function inlineInspection(): BelongsTo
    {
        return $this->belongsTo(InlineInspection::class);
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
