<?php

namespace App\Events;

use App\Models\Alert;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AlertRaised implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public Alert $alert) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel("factory.{$this->alert->factory_id}")];
        if ($this->alert->line_id) {
            $channels[] = new PrivateChannel("factory.{$this->alert->factory_id}.line.{$this->alert->line_id}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'alert.raised';
    }

    public function broadcastWith(): array
    {
        return [
            'alert_id' => $this->alert->id,
            'line_id' => $this->alert->line_id,
            'workstation_id' => $this->alert->workstation_id,
            'alert_type' => $this->alert->alert_type->value,
            'severity' => $this->alert->severity->value,
            'status' => $this->alert->status->value,
            'escalation_level' => $this->alert->escalation_level,
            'message' => $this->alert->message,
            'created_at' => $this->alert->created_at?->toIso8601String(),
        ];
    }
}
