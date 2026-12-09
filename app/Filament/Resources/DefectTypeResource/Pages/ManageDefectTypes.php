<?php

namespace App\Filament\Resources\DefectTypeResource\Pages;

use App\Filament\Resources\DefectTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDefectTypes extends ManageRecords
{
    protected static string $resource = DefectTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
