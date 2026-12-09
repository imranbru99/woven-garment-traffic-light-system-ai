<?php

use App\Models\Line;
use App\Models\User;
use Database\Seeders\DemoFactorySeeder;

it('renders Filament admin dashboard, Inline QC PWA, TV Live Board, and PWA bootstrap API cleanly', function (): void {
    $this->seed(DemoFactorySeeder::class);

    $admin = User::where('email', 'admin@woventls.local')->firstOrFail();
    $qc = User::where('email', 'inlineqc@woventls.local')->firstOrFail();
    $viewer = User::where('email', 'tv@woventls.local')->firstOrFail();
    $line = Line::withoutGlobalScopes()->firstOrFail();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->actingAs($admin)->get('/admin/live-line-board')->assertOk();
    $this->actingAs($admin)->get('/admin/reports')->assertOk();
    $this->actingAs($admin)->get('/admin/ai-advisor')->assertOk();

    $this->actingAs($qc)->get('/pwa/inline')->assertOk();
    $this->actingAs($qc)->getJson('/api/v1/pwa/bootstrap')
        ->assertOk()
        ->assertJsonCount(4, 'lines')
        ->assertJsonCount(120, 'workstations');

    $this->actingAs($viewer)->get('/tv/board')->assertOk();
    $this->actingAs($viewer)->getJson("/api/v1/live-board?line_id={$line->id}")
        ->assertOk()
        ->assertJsonCount(30, 'workstations');
});
