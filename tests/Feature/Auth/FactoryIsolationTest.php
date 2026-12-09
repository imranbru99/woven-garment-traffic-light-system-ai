<?php

use App\Enums\TrafficLightStatus;
use App\Enums\UserRole;
use App\Models\Factory;
use App\Models\Floor;
use App\Models\InlineInspection;
use App\Models\Line;
use App\Models\Operator;
use App\Models\Unit;
use App\Models\User;
use App\Models\UserScope;
use App\Models\Workstation;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('isolates factory data between two factories using global scopes and policies', function (): void {
    $factoryA = Factory::create(['code' => 'FAC-A', 'name' => 'Factory Alpha']);
    $factoryB = Factory::create(['code' => 'FAC-B', 'name' => 'Factory Beta']);

    $unitA = Unit::withoutGlobalScopes()->create(['factory_id' => $factoryA->id, 'code' => 'U1', 'name' => 'Unit 1']);
    $floorA = Floor::withoutGlobalScopes()->create(['factory_id' => $factoryA->id, 'unit_id' => $unitA->id, 'code' => 'F1', 'name' => 'Floor 1']);
    $lineA = Line::withoutGlobalScopes()->create(['factory_id' => $factoryA->id, 'floor_id' => $floorA->id, 'code' => 'L1', 'name' => 'Line 1']);

    $unitB = Unit::withoutGlobalScopes()->create(['factory_id' => $factoryB->id, 'code' => 'U1', 'name' => 'Unit 1']);
    $floorB = Floor::withoutGlobalScopes()->create(['factory_id' => $factoryB->id, 'unit_id' => $unitB->id, 'code' => 'F1', 'name' => 'Floor 1']);
    $lineB = Line::withoutGlobalScopes()->create(['factory_id' => $factoryB->id, 'floor_id' => $floorB->id, 'code' => 'L1', 'name' => 'Line 1']);

    $adminA = User::factory()->create(['factory_id' => $factoryA->id]);
    $adminA->assignRole(UserRole::FactoryAdmin->value);

    $superAdmin = User::factory()->create(['factory_id' => null]);
    $superAdmin->assignRole(UserRole::SuperAdmin->value);

    // Factory Admin A sees only Factory A's line
    $this->actingAs($adminA);
    expect(Line::query()->pluck('id')->all())->toBe([$lineA->id]);
    expect($adminA->can('view', $lineA))->toBeTrue();
    expect($adminA->can('view', $lineB))->toBeFalse();

    // Super Admin sees both factories' lines
    $this->actingAs($superAdmin);
    expect(Line::query()->count())->toBe(2);
    expect($superAdmin->can('view', $lineB))->toBeTrue();
});

it('scopes line supervisor access to assigned line only', function (): void {
    $factory = Factory::create(['code' => 'FAC-S', 'name' => 'Scoped Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'Unit 1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'Floor 1']);
    $line1 = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'Line 1']);
    $line2 = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L2', 'name' => 'Line 2']);

    $supervisor = User::factory()->create(['factory_id' => $factory->id]);
    $supervisor->assignRole(UserRole::Supervisor->value);
    UserScope::create(['user_id' => $supervisor->id, 'factory_id' => $factory->id, 'line_id' => $line1->id]);

    expect($supervisor->can('view', $line1))->toBeTrue();
    expect($supervisor->can('view', $line2))->toBeFalse();
});

it('enforces immutable inline inspection history and forbids manual updates', function (): void {
    $factory = Factory::create(['code' => 'FAC-I', 'name' => 'Immutable Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'Unit 1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'Floor 1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'Line 1']);
    $operator = Operator::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'employee_code' => 'OP001', 'name' => 'Rahim']);
    $ws = Workstation::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'line_id' => $line->id, 'code' => 'WS-01', 'sequence_no' => 1]);
    $qc = User::factory()->create(['factory_id' => $factory->id]);
    $qc->assignRole(UserRole::InlineQc->value);

    $inspection = InlineInspection::withoutGlobalScopes()->create([
        'id' => (string) Str::uuid(),
        'factory_id' => $factory->id,
        'line_id' => $line->id,
        'workstation_id' => $ws->id,
        'operator_id' => $operator->id,
        'inspector_id' => $qc->id,
        'sample_size' => 7,
        'checked_pieces' => 7,
        'defective_pieces' => 2,
        'computed_status' => TrafficLightStatus::Red,
    ]);

    expect($qc->can('update', $inspection))->toBeFalse();
    expect($qc->can('delete', $inspection))->toBeFalse();

    expect(fn () => $inspection->update(['computed_status' => TrafficLightStatus::Green]))
        ->toThrow(DomainException::class);

    expect(fn () => $inspection->delete())
        ->toThrow(DomainException::class);
});
