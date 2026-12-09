<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DefectType;
use App\Models\Line;
use App\Models\Machine;
use App\Models\Operator;
use App\Models\Workstation;
use App\Services\Quality\RuleResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function bootstrap(Request $request, RuleResolverService $ruleResolver): JsonResponse
    {
        $user = $request->user();
        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));

        if (! $user->canAccessFactory($factoryId)) {
            abort(403, 'Unauthorized factory access.');
        }

        $scopedLineIds = $user->scopedLineIds();

        $linesQuery = Line::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('is_active', true)
            ->with(['activeAssignment.style.buyer']);

        if ($scopedLineIds !== null) {
            $linesQuery->whereIn('id', $scopedLineIds);
        }

        $lines = $linesQuery->orderBy('code')->get();
        $lineIds = $lines->pluck('id')->all();

        $workstations = Workstation::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->whereIn('line_id', $lineIds)
            ->where('is_active', true)
            ->with(['currentOperator:id,employee_code,qr_token,name', 'machine:id,machine_code,qr_token,machine_type', 'currentOperation:id,operation_code,name,name_bn'])
            ->orderBy('line_id')
            ->orderBy('sequence_no')
            ->get();

        $defects = DefectType::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where('is_active', true)
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'major' THEN 2 ELSE 3 END")
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_bn', 'category', 'severity']);

        $defaultRule = $ruleResolver->resolve($factoryId);

        return response()->json([
            'factory_id' => $factoryId,
            'server_time' => now()->toIso8601String(),
            'default_rule' => [
                'sample_size' => $defaultRule->sample_size,
                'yellow_min_defective' => $defaultRule->yellow_min_defective,
                'red_min_defective' => $defaultRule->red_min_defective,
                'critical_defect_triggers_red' => $defaultRule->critical_defect_triggers_red,
                'green_recheck_minutes' => $defaultRule->green_recheck_minutes,
                'yellow_recheck_minutes' => $defaultRule->yellow_recheck_minutes,
                'red_recheck_minutes' => $defaultRule->red_recheck_minutes,
                'require_capa_before_red_release' => $defaultRule->require_capa_before_red_release,
            ],
            'lines' => $lines->map(fn (Line $line): array => [
                'id' => $line->id,
                'code' => $line->code,
                'name' => $line->name,
                'style_no' => $line->activeAssignment?->style?->style_no,
                'order_id' => $line->activeAssignment?->order_id,
                'style_id' => $line->activeAssignment?->style_id,
            ]),
            'workstations' => $workstations->map(fn (Workstation $ws): array => [
                'id' => $ws->id,
                'line_id' => $ws->line_id,
                'code' => $ws->code,
                'current_status' => $ws->current_status->value,
                'consecutive_reds' => $ws->consecutive_reds,
                'operator' => $ws->currentOperator ? [
                    'id' => $ws->currentOperator->id,
                    'employee_code' => $ws->currentOperator->employee_code,
                    'qr_token' => $ws->currentOperator->qr_token,
                    'name' => $ws->currentOperator->name,
                ] : null,
                'machine' => $ws->machine ? [
                    'id' => $ws->machine->id,
                    'machine_code' => $ws->machine->machine_code,
                    'qr_token' => $ws->machine->qr_token,
                    'machine_type' => $ws->machine->machine_type,
                ] : null,
                'operation' => $ws->currentOperation ? [
                    'id' => $ws->currentOperation->id,
                    'code' => $ws->currentOperation->operation_code,
                    'name' => $ws->currentOperation->name,
                    'name_bn' => $ws->currentOperation->name_bn,
                ] : null,
            ]),
            'defects' => $defects,
        ]);
    }

    public function resolveQr(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['message' => 'QR code is required.'], 422);
        }

        $user = $request->user();
        $factoryId = (int) ($user->factory_id ?: $request->integer('factory_id'));

        $operator = Operator::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where(fn ($q) => $q->where('qr_token', $code)->orWhere('employee_code', $code))
            ->with(['workstation.line', 'workstation.machine', 'workstation.currentOperation'])
            ->first();

        if ($operator) {
            return response()->json([
                'matched_by' => 'operator',
                'operator' => $operator->only(['id', 'employee_code', 'qr_token', 'name', 'grade']),
                'workstation' => $operator->workstation,
            ]);
        }

        $machine = Machine::withoutGlobalScopes()
            ->where('factory_id', $factoryId)
            ->where(fn ($q) => $q->where('qr_token', $code)->orWhere('machine_code', $code))
            ->with(['workstation.line', 'workstation.currentOperator', 'workstation.currentOperation'])
            ->first();

        if ($machine) {
            return response()->json([
                'matched_by' => 'machine',
                'machine' => $machine->only(['id', 'machine_code', 'qr_token', 'machine_type']),
                'operator' => $machine->workstation?->currentOperator?->only(['id', 'employee_code', 'qr_token', 'name']),
                'workstation' => $machine->workstation,
            ]);
        }

        return response()->json(['message' => 'No operator or machine found for this QR code.'], 404);
    }
}
