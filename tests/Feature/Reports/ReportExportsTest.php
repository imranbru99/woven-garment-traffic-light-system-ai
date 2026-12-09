<?php

use App\Enums\UserRole;
use App\Models\Buyer;
use App\Models\Factory;
use App\Models\Operator;
use App\Models\User;
use Database\Seeders\DemoFactorySeeder;

it('generates PDF summary, Excel XLSX summary, Buyer Audit PDF, and Operator QR card', function (): void {
    $this->seed(DemoFactorySeeder::class);

    $factory = Factory::where('code', 'DWA-01')->firstOrFail();
    $qm = User::where('email', 'qm@woventls.local')->firstOrFail();
    $buyer = Buyer::withoutGlobalScopes()->where('factory_id', $factory->id)->firstOrFail();
    $operator = Operator::withoutGlobalScopes()->where('factory_id', $factory->id)->firstOrFail();

    $this->actingAs($qm);

    $this->get('/exports/summary/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get('/exports/summary/excel')->assertOk();
    $this->get("/exports/buyer-audit/{$buyer->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get("/exports/operators/{$operator->id}/qr")->assertOk()->assertHeader('content-type', 'application/pdf');
});
