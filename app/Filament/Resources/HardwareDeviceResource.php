<?php

namespace App\Filament\Resources;

use App\Enums\HardwareTransportType;
use App\Filament\Resources\HardwareDeviceResource\Pages;
use App\Models\HardwareDevice;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HardwareDeviceResource extends Resource
{
    protected static ?string $model = HardwareDevice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Hardware';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('device_uid')->required()->unique(ignoreRecord: true)->maxLength(64)->placeholder('ESP32-L1-WS01'),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('workstation_id')->relationship('workstation', 'code')->searchable()->preload(),
            Select::make('transport')->options(HardwareTransportType::class)->default(HardwareTransportType::Http)->required(),
            TextInput::make('firmware_version')->maxLength(32)->placeholder('1.0.0'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('device_uid')->searchable()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('workstation.code')->label('Workstation'),
                TextColumn::make('transport')->badge(),
                TextColumn::make('current_light_color')->badge()->label('Light'),
                IconColumn::make('is_online')->boolean()->label('Online'),
                TextColumn::make('last_heartbeat_at')->since()->label('Last Seen'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHardwareDevices::route('/')];
    }
}
