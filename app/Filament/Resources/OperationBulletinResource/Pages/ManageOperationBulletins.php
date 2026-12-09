<?php

namespace App\Filament\Resources\OperationBulletinResource\Pages;

use App\Filament\Resources\OperationBulletinResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOperationBulletins extends ManageRecords
{
    protected static string $resource = OperationBulletinResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
