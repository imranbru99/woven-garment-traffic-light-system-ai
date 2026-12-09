<?php

namespace App\Filament\Widgets;

use App\Services\Reports\ParetoReportService;
use Filament\Widgets\ChartWidget;

class TopDefectsParetoChart extends ChartWidget
{
    protected ?string $heading = 'Top Defects Pareto (Last 7 Days)';

    protected function getData(): array
    {
        $factoryId = (int) (auth()->user()?->factory_id ?: 1);
        $items = app(ParetoReportService::class)->topDefects(
            $factoryId,
            now()->subDays(6)->toDateString(),
            now()->toDateString(),
            null,
            8
        );

        return [
            'datasets' => [
                [
                    'label' => 'Defect Count',
                    'data' => $items->pluck('count')->all(),
                    'backgroundColor' => '#ef4444',
                ],
                [
                    'label' => 'Cumulative %',
                    'data' => $items->pluck('cumulative_pct')->all(),
                    'type' => 'line',
                    'borderColor' => '#0ea5e9',
                    'fill' => false,
                ],
            ],
            'labels' => $items->pluck('code')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
