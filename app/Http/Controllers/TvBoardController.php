<?php

namespace App\Http\Controllers;

use App\Enums\AlertStatus;
use App\Enums\TrafficLightStatus;
use App\Models\Alert;
use App\Models\Line;
use App\Models\Workstation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TvBoardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->can('board.view'), 403);

        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));
        $lines = Line::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $selectedLineId = (int) ($request->integer('line_id') ?: ($lines->first()?->id ?? 0));

        return view('tv.board', [
            'factoryId' => $factoryId,
            'lines' => $lines,
            'selectedLineId' => $selectedLineId,
            'reverbConfig' => [
                'key' => config('broadcasting.connections.reverb.key'),
                'host' => config('broadcasting.connections.reverb.options.host', request()->getHost()),
                'port' => config('broadcasting.connections.reverb.options.port', 8080),
                'scheme' => config('broadcasting.connections.reverb.options.scheme', 'http'),
            ],
        ]);
    }

    public function snapshot(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('board.view'), 403);

        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));
        if (! $user->canAccessFactory($factoryId)) {
            abort(403);
        }

        $lineId = $request->integer('line_id');
        $line = Line::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->with(['floor', 'activeAssignment.style.buyer', 'lineChief:id,name', 'supervisor:id,name'])
            ->findOrFail($lineId);

        abort_unless($user->canAccessLine($line), 403);

        $workstations = Workstation::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $line->id)
            ->where('is_active', true)
            ->with(['currentOperator:id,employee_code,name', 'currentOperation:id,name,name_bn', 'machine:id,machine_code'])
            ->orderBy('sequence_no')
            ->get();

        $counts = [
            'green' => $workstations->where('current_status', TrafficLightStatus::Green)->count(),
            'yellow' => $workstations->where('current_status', TrafficLightStatus::Yellow)->count(),
            'red' => $workstations->where('current_status', TrafficLightStatus::Red)->count(),
            'idle' => $workstations->where('current_status', TrafficLightStatus::Idle)->count(),
        ];

        $openAlerts = Alert::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('line_id', $line->id)
            ->whereIn('status', [AlertStatus::Open->value, AlertStatus::Escalated->value, AlertStatus::Acknowledged->value])
            ->latest()
            ->limit(10)
            ->get(['id', 'workstation_id', 'alert_type', 'severity', 'status', 'escalation_level', 'message', 'created_at']);

        return response()->json([
            'line' => [
                'id' => $line->id,
                'code' => $line->code,
                'name' => $line->name,
                'floor' => $line->floor?->name,
                'layout_columns' => $line->layout_columns ?: 6,
                'style_no' => $line->activeAssignment?->style?->style_no,
                'buyer' => $line->activeAssignment?->style?->buyer?->name,
                'target_per_hour' => $line->activeAssignment?->target_per_hour,
                'supervisor' => $line->supervisor?->name,
                'line_chief' => $line->lineChief?->name,
            ],
            'counts' => $counts,
            'workstations' => $workstations->map(fn (Workstation $ws): array => [
                'id' => $ws->id,
                'code' => $ws->code,
                'sequence_no' => $ws->sequence_no,
                'grid_row' => $ws->grid_row,
                'grid_col' => $ws->grid_col,
                'status' => $ws->current_status->value,
                'hex_color' => $ws->current_status->hexColor(),
                'consecutive_reds' => $ws->consecutive_reds,
                'overdue' => $ws->isOverdue(),
                'operator_name' => $ws->currentOperator?->name,
                'operator_code' => $ws->currentOperator?->employee_code,
                'operation_name' => $ws->currentOperation?->localizedName(),
                'machine_code' => $ws->machine?->machine_code,
                'last_inspected_at' => $ws->last_inspected_at?->toIso8601String(),
                'next_due_at' => $ws->next_due_at?->toIso8601String(),
            ]),
            'open_alerts' => $openAlerts,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
