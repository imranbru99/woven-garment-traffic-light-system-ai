<?php

namespace App\Filament\Resources\WorkstationResource\Pages;

use App\Filament\Resources\WorkstationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWorkstations extends ManageRecords
{
    protected static string $resource = WorkstationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
