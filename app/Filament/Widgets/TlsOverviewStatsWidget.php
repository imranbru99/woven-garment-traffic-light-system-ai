<?php

namespace App\Filament\Widgets;

use App\Enums\AlertStatus;
use App\Enums\TrafficLightStatus;
use App\Models\Alert;
use App\Models\DailyLineSummary;
use App\Models\Workstation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TlsOverviewStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $green = Workstation::query()->where('current_status', TrafficLightStatus::Green->value)->count();
        $yellow = Workstation::query()->where('current_status', TrafficLightStatus::Yellow->value)->count();
        $red = Workstation::query()->where('current_status', TrafficLightStatus::Red->value)->count();
        $openAlerts = Alert::query()->whereIn('status', [AlertStatus::Open->value, AlertStatus::Escalated->value])->count();

        $today = DailyLineSummary::query()->whereDate('summary_date', today())->get();
        $avgDhu = $today->isNotEmpty() ? round((float) $today->avg('dhu'), 2) : 0.0;
        $avgEff = $today->isNotEmpty() ? round((float) $today->avg('efficiency_pct'), 1) : 0.0;

        return [
            Stat::make('Green Workstations', (string) $green)->color('success')->icon('heroicon-o-check-circle'),
            Stat::make('Yellow Workstations', (string) $yellow)->color('warning')->icon('heroicon-o-exclamation-circle'),
            Stat::make('Red Workstations', (string) $red)->color('danger')->icon('heroicon-o-shield-exclamation'),
            Stat::make('Open Escalated Alerts', (string) $openAlerts)->color($openAlerts > 0 ? 'danger' : 'success'),
            Stat::make('Today Avg DHU', number_format($avgDhu, 2))->color($avgDhu > 8 ? 'danger' : 'info'),
            Stat::make('Today Avg Efficiency', "{$avgEff}%")->color('primary'),
        ];
    }
}
