<?php

use App\Actions\Alerts\RecordCorrectiveAction;
use App\Enums\AlertStatus;
use App\Enums\BundleHoldStatus;
use App\Enums\CorrectiveActionStatus;
use App\Enums\DefectCategory;
use App\Enums\DefectSeverity;
use App\Enums\RootCauseCategory;
use App\Enums\TrafficLightStatus;
use App\Enums\UserRole;
use App\Events\WorkstationStatusChanged;
use App\Models\Alert;
use App\Models\BundleHold;
use App\Models\DefectType;
use App\Models\Factory;
use App\Models\Floor;
use App\Models\InlineInspection;
use App\Models\Line;
use App\Models\Machine;
use App\Models\Operator;
use App\Models\Unit;
use App\Models\User;
use App\Models\Workstation;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

function setupInlineScenario(): array
{
    $factory = Factory::create(['code' => 'FAC-IN', 'name' => 'Inline Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'Unit 1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'Floor 1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'Line 1']);
    $machine = Machine::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'machine_code' => 'MC-01', 'machine_type' => 'SNLS']);
    $operator = Operator::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'employee_code' => 'EMP-01', 'name' => 'Karim']);
    $ws = Workstation::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'line_id' => $line->id,
        'machine_id' => $machine->id,
        'current_operator_id' => $operator->id,
        'code' => 'WS-01',
        'sequence_no' => 1,
    ]);
    $majorDefect = DefectType::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'code' => 'OS',
        'name' => 'Open Seam',
        'category' => DefectCategory::Stitching,
        'severity' => DefectSeverity::Major,
    ]);
    $qc = User::factory()->create(['factory_id' => $factory->id]);
    $qc->assignRole(UserRole::InlineQc->value);

    $supervisor = User::factory()->create(['factory_id' => $factory->id]);
    $supervisor->assignRole(UserRole::Supervisor->value);

    return compact('factory', 'line', 'machine', 'operator', 'ws', 'majorDefect', 'qc', 'supervisor');
}

it('records Red inspection, holds bundle, blocks premature Green, and clears Red after CAPA + passing reinspection', function (): void {
    Event::fake([WorkstationStatusChanged::class]);
    $s = setupInlineScenario();
    $this->actingAs($s['qc']);

    // 1. Trigger Red (2 defective pieces)
    $redRes = $this->postJson('/api/v1/inline-inspections', [
        'workstation_id' => $s['ws']->id,
        'operator_id' => $s['operator']->id,
        'checked_pieces' => 7,
        'defective_pieces' => 2,
        'defects' => [['defect_type_id' => $s['majorDefect']->id, 'count' => 2]],
        'bundle_no' => 'BDL-501',
    ]);

    $redRes->assertCreated()
        ->assertJsonPath('inspection.computed_status', 'red');

    $redId = $redRes->json('inspection.id');
    expect($s['ws']->fresh()->current_status)->toBe(TrafficLightStatus::Red);
    expect(BundleHold::withoutGlobalScopes()->where('inline_inspection_id', $redId)->where('status', BundleHoldStatus::Held->value)->exists())->toBeTrue();
    expect(Alert::withoutGlobalScopes()->where('inline_inspection_id', $redId)->where('status', AlertStatus::Open->value)->exists())->toBeTrue();
    Event::assertDispatched(WorkstationStatusChanged::class);

    // 2. Attempt passing re-inspection BEFORE CAPA -> remains Red with blocked_reason
    $blockedRes = $this->postJson('/api/v1/inline-inspections', [
        'workstation_id' => $s['ws']->id,
        'operator_id' => $s['operator']->id,
        'inspection_type' => 'reinspection',
        'checked_pieces' => 7,
        'defective_pieces' => 0,
    ]);

    $blockedRes->assertCreated()
        ->assertJsonPath('inspection.computed_status', 'red');
    expect($blockedRes->json('inspection.blocked_reason'))->toContain('CAPA');

    // 3. Supervisor logs CAPA
    $redInspection = InlineInspection::withoutGlobalScopes()->findOrFail($redId);
    $capa = app(RecordCorrectiveAction::class)->execute($redInspection, $s['supervisor'], [
        'root_cause_category' => RootCauseCategory::OperatorSkill,
        'root_cause_notes' => 'Operator misaligned seam guide.',
        'action_taken' => 'Re-aligned seam guide and supervised 5 practice seams.',
    ]);
    expect($capa->status)->toBe(CorrectiveActionStatus::Implemented);

    // 4. Re-inspection passes (7 pieces, 0 defects) -> clears Red to Green, releases bundle hold, verifies CAPA, resolves alert
    $passRes = $this->postJson('/api/v1/inline-inspections', [
        'workstation_id' => $s['ws']->id,
        'operator_id' => $s['operator']->id,
        'inspection_type' => 'reinspection',
        'checked_pieces' => 7,
        'defective_pieces' => 0,
    ]);

    $passRes->assertCreated()
        ->assertJsonPath('inspection.computed_status', 'green');
    expect($s['ws']->fresh()->current_status)->toBe(TrafficLightStatus::Green);
    expect(BundleHold::withoutGlobalScopes()->where('inline_inspection_id', $redId)->value('status'))->toBe(BundleHoldStatus::Released);
    expect($capa->fresh()->status)->toBe(CorrectiveActionStatus::Verified);
    expect(Alert::withoutGlobalScopes()->where('inline_inspection_id', $redId)->value('status'))->toBe(AlertStatus::Resolved);
});

it('syncs offline inspection batches without creating duplicates on retry', function (): void {
    $s = setupInlineScenario();
    $this->actingAs($s['qc']);

    $uuid1 = (string) Str::uuid();
    $uuid2 = (string) Str::uuid();

    $payload = [
        'inspections' => [
            [
                'client_uuid' => $uuid1,
                'workstation_id' => $s['ws']->id,
                'operator_id' => $s['operator']->id,
                'checked_pieces' => 7,
                'defective_pieces' => 0,
                'client_created_at' => now()->subMinutes(10)->toIso8601String(),
            ],
            [
                'client_uuid' => $uuid2,
                'workstation_id' => $s['ws']->id,
                'operator_id' => $s['operator']->id,
                'checked_pieces' => 7,
                'defective_pieces' => 1,
                'defects' => [['defect_type_id' => $s['majorDefect']->id, 'count' => 1]],
                'client_created_at' => now()->subMinutes(5)->toIso8601String(),
            ],
        ],
    ];

    $first = $this->postJson('/api/v1/inline-inspections/sync', $payload);
    $first->assertOk()
        ->assertJsonPath('synced_count', 2)
        ->assertJsonPath('duplicate_count', 0);

    // Retry exact same batch (e.g. flaky tablet Wi-Fi)
    $retry = $this->postJson('/api/v1/inline-inspections/sync', $payload);
    $retry->assertOk()
        ->assertJsonPath('synced_count', 0)
        ->assertJsonPath('duplicate_count', 2);

    expect(InlineInspection::withoutGlobalScopes()->whereIn('id', [$uuid1, $uuid2])->count())->toBe(2);
});

it('validates and stores inspection defect photos scoped to factory', function (): void {
    Storage::fake('local');
    $s = setupInlineScenario();
    $this->actingAs($s['qc']);

    $res = $this->postJson('/api/v1/inline-inspections', [
        'workstation_id' => $s['ws']->id,
        'operator_id' => $s['operator']->id,
        'checked_pieces' => 7,
        'defective_pieces' => 1,
    ]);
    $id = $res->json('inspection.id');

    $upload = $this->post("/api/v1/inline-inspections/{$id}/photos", [
        'photo' => UploadedFile::fake()->image('defect.jpg', 640, 480),
    ]);

    $upload->assertCreated()->assertJsonPath('ai_suggestion_queued', false);

    $photoId = $upload->json('id');
    $this->get("/photos/{$photoId}")->assertOk();
});
