<?php

namespace App\Filament\Resources\TlsRuleResource\Pages;

use App\Filament\Resources\TlsRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTlsRules extends ManageRecords
{
    protected static string $resource = TlsRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
