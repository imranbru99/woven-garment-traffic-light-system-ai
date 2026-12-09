<?php

namespace App\Filament\Pages;

use App\Enums\TrafficLightStatus;
use App\Models\Line;
use App\Models\Workstation;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class LiveLineBoardPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static string|UnitEnum|null $navigationGroup = 'Live Operations';

    protected static ?string $navigationLabel = 'Live Line Board';

    protected static ?string $slug = 'live-line-board';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.live-line-board';

    public ?int $selectedLineId = null;

    public function mount(): void
    {
        $this->selectedLineId = Line::query()->orderBy('code')->value('id');
    }

    public function getLinesProperty(): Collection
    {
        return Line::query()->where('is_active', true)->orderBy('code')->get();
    }

    public function getWorkstationsProperty(): Collection
    {
        if (! $this->selectedLineId) {
            return collect();
        }

        return Workstation::query()
            ->where('line_id', $this->selectedLineId)
            ->where('is_active', true)
            ->with(['currentOperator', 'currentOperation', 'machine'])
            ->orderBy('sequence_no')
            ->get();
    }

    public function getStatusSummaryProperty(): array
    {
        $ws = $this->workstations;

        return [
            'green' => $ws->where('current_status', TrafficLightStatus::Green)->count(),
            'yellow' => $ws->where('current_status', TrafficLightStatus::Yellow)->count(),
            'red' => $ws->where('current_status', TrafficLightStatus::Red)->count(),
            'idle' => $ws->where('current_status', TrafficLightStatus::Idle)->count(),
        ];
    }
}
