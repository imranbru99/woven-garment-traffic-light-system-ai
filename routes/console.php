<?php

use App\Actions\Alerts\EscalateOverdueAlertsAction;
use App\Jobs\Ai\ComputeRiskScoresJob;
use App\Jobs\Ai\GenerateDailyLineSummaryJob;
use App\Models\Factory;
use App\Services\Hardware\HardwareMonitorService;
use App\Services\Summaries\SummaryAggregatorService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function (EscalateOverdueAlertsAction $action): void {
    $action->execute();
})->everyMinute()->name('tls-escalate-overdue-alerts')->withoutOverlapping();

Schedule::call(function (HardwareMonitorService $monitor): void {
    $monitor->detectOfflineDevices();
})->everyMinute()->name('tls-monitor-hardware-heartbeats')->withoutOverlapping();

Schedule::call(function (SummaryAggregatorService $aggregator): void {
    $today = now()->toDateString();
    Factory::query()->where('is_active', true)->pluck('id')->each(
        fn (int $factoryId) => $aggregator->rebuildForFactoryDate($factoryId, $today)
    );
})->everyFifteenMinutes()->name('tls-rebuild-daily-summaries')->withoutOverlapping();

Schedule::call(function (): void {
    $today = now()->toDateString();
    Factory::query()->where('is_active', true)->with('lines')->get()->each(function (Factory $factory) use ($today): void {
        ComputeRiskScoresJob::dispatch($factory->id, $today);
        foreach ($factory->lines as $line) {
            GenerateDailyLineSummaryJob::dispatch($factory->id, $line->id, $today, $factory->default_locale ?: 'en');
        }
    });
})->dailyAt('18:30')->timezone('Asia/Dhaka')->name('tls-daily-ai-insights');

Schedule::command('backup:clean')->dailyAt('01:00')->timezone('Asia/Dhaka');
Schedule::command('backup:run')->dailyAt('01:30')->timezone('Asia/Dhaka');
