<?php

namespace App\Filament\Pages;

use App\Models\Buyer;
use App\Services\Reports\ParetoReportService;
use App\Services\Reports\PerformanceReportService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class ReportsDashboardPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Reports & AI';

    protected static ?string $navigationLabel = 'Quality Reports & Exports';

    protected static ?string $slug = 'reports';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.reports-dashboard';

    public string $fromDate;

    public string $toDate;

    public ?int $selectedBuyerId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public function mount(): void
    {
        $this->fromDate = now()->subDays(6)->toDateString();
        $this->toDate = now()->toDateString();
        $this->selectedBuyerId = Buyer::query()->value('id');
    }

    public function getLinePerformanceProperty(): Collection
    {
        $factoryId = (int) (auth()->user()?->factory_id ?: 1);

        return app(PerformanceReportService::class)->linePerformance($factoryId, $this->fromDate, $this->toDate);
    }

    public function getParetoDefectsProperty(): Collection
    {
        $factoryId = (int) (auth()->user()?->factory_id ?: 1);

        return app(ParetoReportService::class)->topDefects($factoryId, $this->fromDate, $this->toDate);
    }

    public function getBuyersProperty(): Collection
    {
        return Buyer::query()->orderBy('name')->get();
    }
}
