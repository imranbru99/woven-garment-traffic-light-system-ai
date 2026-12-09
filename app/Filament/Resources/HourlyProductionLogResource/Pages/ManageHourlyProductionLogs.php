<?php

namespace App\Filament\Resources\HourlyProductionLogResource\Pages;

use App\Filament\Resources\HourlyProductionLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHourlyProductionLogs extends ManageRecords
{
    protected static string $resource = HourlyProductionLogResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
