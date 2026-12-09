<?php

namespace App\Filament\Resources\LineStoppageResource\Pages;

use App\Filament\Resources\LineStoppageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLineStoppages extends ManageRecords
{
    protected static string $resource = LineStoppageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(function (array $data): array {
                $data['reported_by'] = auth()->id();

                return $data;
            }),
        ];
    }
}
