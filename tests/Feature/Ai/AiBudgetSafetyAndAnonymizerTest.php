<?php

use App\Enums\AiFeature;
use App\Enums\TrafficLightStatus;
use App\Enums\UserRole;
use App\Models\AiCallLog;
use App\Models\Factory;
use App\Models\Floor;
use App\Models\Line;
use App\Models\Operator;
use App\Models\Unit;
use App\Models\User;
use App\Models\Workstation;
use App\Services\Ai\AiDataAnonymizer;
use App\Services\Ai\AiManager;
use App\Services\Ai\DailySummaryService;
use App\Services\Ai\ManagerQaService;
use App\Services\Ai\RiskScoringService;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('anonymizes operator names, emails, and phones before sending data to AI', function (): void {
    $anonymizer = new AiDataAnonymizer;

    $sanitized = $anonymizer->sanitizePayload([
        'operator_id' => 42,
        'operator_name' => 'Rahim Mia',
        'notes' => 'Rahim Mia called +8801712345678 and emailed rahim@factory.com',
    ], ['Rahim Mia']);

    expect($sanitized['operator_name'])->toBe('OP-0042')
        ->and($sanitized['notes'])->not->toContain('Rahim Mia')
        ->and($sanitized['notes'])->toContain('[REDACTED_PHONE]')
        ->and($sanitized['notes'])->toContain('[REDACTED_EMAIL]');
});

it('returns not enough data instead of guessing when factory has little history', function (): void {
    $factory = Factory::create(['code' => 'FAC-AI', 'name' => 'New Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'U1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'F1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'L1']);

    $summary = app(DailySummaryService::class)->generateForLine($factory->id, $line->id, today()->toDateString(), 'en');
    expect($summary->content)->toContain('Not enough data');

    $risks = app(RiskScoringService::class)->computeForFactory($factory->id);
    expect($risks->first()->risk_level)->toBe('insufficient_data');
});

it('enforces monthly AI budget cap and degrades gracefully when AI is unavailable', function (): void {
    $factory = Factory::create(['code' => 'FAC-BUD', 'name' => 'Budget Factory']);
    $factory->setSetting('ai.monthly_budget_usd', 5.00);

    AiCallLog::withoutGlobalScopes()->create([
        'factory_id' => $factory->id,
        'provider' => 'openai',
        'model' => 'gpt-4o-mini',
        'feature' => AiFeature::DailySummary,
        'estimated_cost_usd' => 5.50,
        'status' => 'success',
    ]);

    $result = app(AiManager::class)->safeComplete(
        factoryId: $factory->id,
        feature: AiFeature::ManagerQa,
        systemPrompt: 'System',
        userPrompt: 'Question',
    );

    expect($result['ok'])->toBeFalse()
        ->and($result['status'])->toBe('budget_exceeded')
        ->and($result['log']->status)->toBe('budget_exceeded');
});

it('answers manager natural-language questions using predefined safe tools only and logs reserved vision webhook without changing TLS colour', function (): void {
    $factory = Factory::create(['code' => 'FAC-QA', 'name' => 'QA Factory']);
    $unit = Unit::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'code' => 'U1', 'name' => 'U1']);
    $floor = Floor::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'unit_id' => $unit->id, 'code' => 'F1', 'name' => 'F1']);
    $line = Line::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'floor_id' => $floor->id, 'code' => 'L1', 'name' => 'L1']);
    $ws = Workstation::withoutGlobalScopes()->create(['factory_id' => $factory->id, 'line_id' => $line->id, 'code' => 'WS-01', 'sequence_no' => 1, 'current_status' => TrafficLightStatus::Green]);

    $qm = User::factory()->create(['factory_id' => $factory->id]);
    $qm->assignRole(UserRole::QualityManager->value);

    $conv = app(ManagerQaService::class)->ask($qm, $factory->id, 'Show top defects and line DHU');
    expect($conv->tool_calls_used)->toContain('top_defects_query')
        ->and($conv->tool_calls_used)->toContain('line_performance_query')
        ->and($conv->answer)->not->toBeEmpty();

    // Reserved camera vision webhook logs event without overriding Green status
    $this->actingAs($qm);
    $this->postJson('/api/v1/vision/events', [
        'workstation_id' => $ws->id,
        'camera_device_id' => 'CAM-L1-01',
        'detections' => [['label' => 'open_seam', 'confidence' => 0.92]],
    ])->assertAccepted();

    expect($ws->fresh()->current_status)->toBe(TrafficLightStatus::Green);
});
