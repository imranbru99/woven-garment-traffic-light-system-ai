<?php

namespace App\Events;

use App\Models\Alert;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AlertEscalated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public Alert $alert) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("factory.{$this->alert->factory_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'alert.escalated';
    }

    public function broadcastWith(): array
    {
        return [
            'alert_id' => $this->alert->id,
            'line_id' => $this->alert->line_id,
            'workstation_id' => $this->alert->workstation_id,
            'escalation_level' => $this->alert->escalation_level,
            'message' => $this->alert->message,
        ];
    }
}
