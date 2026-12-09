<?php

namespace App\Filament\Resources\HardwareDeviceResource\Pages;

use App\Filament\Resources\HardwareDeviceResource;
use App\Models\HardwareDevice;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageHardwareDevices extends ManageRecords
{
    protected static string $resource = HardwareDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $plainToken = HardwareDevice::generateToken();
                    $data['api_token_hash'] = HardwareDevice::hashToken($plainToken);
                    session()->flash('generated_hw_token', $plainToken);

                    return $data;
                })
                ->after(function (): void {
                    if ($token = session('generated_hw_token')) {
                        Notification::make()
                            ->title('Device registered — copy API token now (shown once)')
                            ->body($token)
                            ->persistent()
                            ->success()
                            ->send();
                    }
                }),
        ];
    }
}
