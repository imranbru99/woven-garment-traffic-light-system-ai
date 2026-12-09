<?php

use App\Actions\Alerts\EscalateOverdueAlertsAction;
use App\Actions\Alerts\RecordCorrectiveAction;
use App\Actions\Endline\RecordEndlineInspectionAction;
use App\Actions\Maintenance\UpdateTicketLifecycleAction;
use App\Actions\Production\LogHourlyProductionAction;
use App\Actions\Production\RecordLineStoppageAction;
use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\DefectCategory;
use App\Enums\DefectSeverity;
use App\Enums\EndlineResult;
use App\Enums\MaintenanceStatus;
use App\Enums\RootCauseCategory;
use App\Enums\StoppageReason;
use App\Enums\TrafficLightStatus;
use App\Enums\UserRole;
use App\Models\Alert;
use App\Models\Buyer;
use App\Models\DefectType;
use App\Models\Factory;
use App\Models\Floor;
use App\Models\InlineInspection;
use App\Models\Line;
use App\Models\Machine;
use App\Models\MaintenanceTicket;
use App\Models\Operator;
use App\Models\Order;
use App\Models\Style;
use App\Models\Unit;
use App\Models\User;
use App\Models\Workstation;
use App\Services\Quality\EndlineMetricsService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('escalates overdue open Red alerts to Level 1 and Level 2 automatically', function (): void {
    $factory = Factory::create(['code' => 'FAC-ESC', 'name' => 'Escalation Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'Unit 1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'Floor 1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'Line 1']);

    $alert = Alert::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'line_id' => $line->id,
        'alert_type' => AlertType::RedFlag,
        'status' => AlertStatus::Open,
        'escalation_level' => 0,
        'message' => 'Unattended Red',
    ]);
    // Backdate created_at beyond L2 threshold (35 min > 30 min)
    Alert::withoutGlobalScopes()->where('id', $alert->id)->update(['created_at' => now()->subMinutes(35)]);

    $count = app(EscalateOverdueAlertsAction::class)->execute();

    expect($count)->toBe(1);
    expect($alert->fresh()->escalation_level)->toBe(2)
        ->and($alert->fresh()->status)->toBe(AlertStatus::Escalated);
});

it('raises maintenance ticket from machine-fault Red CAPA and calculates response and repair times', function (): void {
    $factory = Factory::create(['code' => 'FAC-MT', 'name' => 'Maintenance Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'U1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'F1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'L1']);
    $machine = Machine::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'machine_code' => 'MC-99', 'machine_type' => 'SNLS']);
    $operator = Operator::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'employee_code' => 'OP-99', 'name' => 'Mina']);
    $ws = Workstation::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'line_id' => $line->id, 'machine_id' => $machine->id, 'code' => 'WS-09', 'sequence_no' => 9]);

    $sup = User::factory()->create(['factory_id' => $factory->id]);
    $sup->assignRole(UserRole::Supervisor->value);
    $mech = User::factory()->create(['factory_id' => $factory->id]);
    $mech->assignRole(UserRole::Maintenance->value);

    $inspection = InlineInspection::withoutGlobalScopes()->create([
        'id' => (string) Str::uuid(),
        'factory_id' => $factory->id,
        'line_id' => $line->id,
        'workstation_id' => $ws->id,
        'operator_id' => $operator->id,
        'machine_id' => $machine->id,
        'inspector_id' => $sup->id,
        'sample_size' => 7,
        'checked_pieces' => 7,
        'defective_pieces' => 3,
        'computed_status' => TrafficLightStatus::Red,
    ]);

    app(RecordCorrectiveAction::class)->execute($inspection, $sup, [
        'root_cause_category' => RootCauseCategory::MachineFault,
        'root_cause_notes' => 'Looper timing off causing skip stitch',
        'action_taken' => 'Called maintenance mechanic',
        'create_maintenance_ticket' => true,
    ]);

    $ticket = MaintenanceTicket::withoutGlobalScopes()->where('inline_inspection_id', $inspection->id)->first();
    expect($ticket)->not->toBeNull()
        ->and($machine->fresh()->status)->toBe('under_maintenance');

    $lifecycle = app(UpdateTicketLifecycleAction::class);
    $ticket = $lifecycle->respond($ticket, $mech->id, $ticket->reported_at->addMinutes(12));
    expect($ticket->response_time_minutes)->toBe(12)
        ->and($ticket->status)->toBe(MaintenanceStatus::InProgress);

    $ticket = $lifecycle->resolve($ticket, 'Re-timed looper and replaced needle', 'DBx1 #14', $ticket->responded_at->addMinutes(25));
    expect($ticket->repair_time_minutes)->toBe(25)
        ->and($ticket->status)->toBe(MaintenanceStatus::Resolved)
        ->and($machine->fresh()->status)->toBe('active');
});

it('calculates end-line DHU, RFT%, defect rate, hourly efficiency, and stoppage downtime accurately', function (): void {
    $factory = Factory::create(['code' => 'FAC-EL', 'name' => 'Endline Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'U1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'F1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'L1']);
    $buyer = Buyer::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'B1', 'name' => 'Buyer 1']);
    $style = Style::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'buyer_id' => $buyer->id, 'style_no' => 'ST-1', 'name' => 'Shirt', 'smv' => 20.00]);
    $order = Order::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'buyer_id' => $buyer->id, 'style_id' => $style->id, 'po_number' => 'PO-1', 'total_qty' => 1000]);
    $defect = DefectType::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'BS', 'name' => 'Broken Stitch', 'category' => DefectCategory::Stitching, 'severity' => DefectSeverity::Major]);
    $qc = User::factory()->create(['factory_id' => $factory->id]);

    $endlineAction = app(RecordEndlineInspectionAction::class);

    // 8 Pass, 1 Alter (2 defects), 1 Reject (1 defect) => 10 checked, 3 total defects => DHU 30.0, RFT 80.0%, Defect Rate 20.0%
    for ($i = 0; $i < 8; $i++) {
        $endlineAction->execute([
            'factory_id' => $factory->id, 'line_id' => $line->id, 'order_id' => $order->id,
            'style_id' => $style->id, 'inspector_id' => $qc->id, 'result' => EndlineResult::Pass,
        ]);
    }
    $endlineAction->execute([
        'factory_id' => $factory->id, 'line_id' => $line->id, 'order_id' => $order->id,
        'style_id' => $style->id, 'inspector_id' => $qc->id, 'result' => EndlineResult::Alter,
        'defects' => [['defect_type_id' => $defect->id, 'count' => 2]],
    ]);
    $endlineAction->execute([
        'factory_id' => $factory->id, 'line_id' => $line->id, 'order_id' => $order->id,
        'style_id' => $style->id, 'inspector_id' => $qc->id, 'result' => EndlineResult::Reject,
        'defects' => [['defect_type_id' => $defect->id, 'count' => 1]],
    ]);

    $metrics = app(EndlineMetricsService::class)->forLineOnDate($factory->id, $line->id, today()->toDateString());
    expect($metrics->totalChecked)->toBe(10)
        ->and($metrics->dhu)->toBe(30.0)
        ->and($metrics->rftPct)->toBe(80.0)
        ->and($metrics->defectRatePct)->toBe(20.0);

    // Hourly production: 60 pcs * 20 SMV = 1200 earned / (30 ops * 60 min = 1800) = 66.67% efficiency
    $prod = app(LogHourlyProductionAction::class)->execute(
        factoryId: $factory->id,
        lineId: $line->id,
        productionDate: today()->toDateString(),
        hourSlot: 1,
        targetQty: 75,
        actualQty: 60,
        presentOperators: 30,
        workingMinutes: 60,
        orderId: $order->id,
        styleId: $style->id,
        recordedBy: $qc->id,
    );
    expect((float) $prod->efficiency_pct)->toBe(66.67);

    // Stoppage downtime calculation
    $stoppageAction = app(RecordLineStoppageAction::class);
    $start = now()->subMinutes(18);
    $stoppage = $stoppageAction->start($factory->id, $line->id, StoppageReason::PowerOutage, $qc->id, 30, 'Generator switchover', $start);
    $resolved = $stoppageAction->resolve($stoppage, $qc->id, $start->copy()->addMinutes(18));
    expect($resolved->duration_minutes)->toBe(18);
});
