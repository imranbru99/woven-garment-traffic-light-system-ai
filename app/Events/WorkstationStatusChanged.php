<?php

namespace App\Events;

use App\Models\InlineInspection;
use App\Models\Workstation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkstationStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Workstation $workstation,
        public InlineInspection $inspection,
        public bool $isRepeatedRed = false,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("factory.{$this->workstation->factory_id}"),
            new PrivateChannel("factory.{$this->workstation->factory_id}.line.{$this->workstation->line_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'workstation.status.changed';
    }

    public function broadcastWith(): array
    {
        $this->workstation->loadMissing(['currentOperator:id,employee_code,name', 'currentOperation:id,name,name_bn', 'machine:id,machine_code']);

        return [
            'workstation_id' => $this->workstation->id,
            'code' => $this->workstation->code,
            'line_id' => $this->workstation->line_id,
            'status' => $this->workstation->current_status->value,
            'hex_color' => $this->workstation->current_status->hexColor(),
            'consecutive_reds' => $this->workstation->consecutive_reds,
            'is_repeated_red' => $this->isRepeatedRed,
            'operator_name' => $this->workstation->currentOperator?->name,
            'operator_code' => $this->workstation->currentOperator?->employee_code,
            'operation_name' => $this->workstation->currentOperation?->name,
            'machine_code' => $this->workstation->machine?->machine_code,
            'defective_pieces' => $this->inspection->defective_pieces,
            'checked_pieces' => $this->inspection->checked_pieces,
            'last_inspected_at' => $this->workstation->last_inspected_at?->toIso8601String(),
            'next_due_at' => $this->workstation->next_due_at?->toIso8601String(),
        ];
    }
}
