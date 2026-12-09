<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MachineResource\Pages;
use App\Models\Machine;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MachineResource extends Resource
{
    protected static ?string $model = Machine::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('machine_code')->required()->maxLength(48),
            Select::make('machine_type')->options([
                'SNLS' => 'Single Needle Lockstitch (SNLS)',
                'DNLS' => 'Double Needle Lockstitch (DNLS)',
                'Overlock' => 'Overlock (3/4/5 Thread)',
                'Feed-of-Arm' => 'Feed-of-Arm (FOA)',
                'Bartack' => 'Bartack',
                'Buttonhole' => 'Buttonhole',
                'Button Attach' => 'Button Attach',
                'Waistband' => 'Waistband Kansai',
                'Pocket Welt' => 'Auto Pocket Welt',
            ])->required()->searchable(),
            TextInput::make('brand')->maxLength(64),
            TextInput::make('model')->maxLength(64),
            TextInput::make('serial_no')->maxLength(80),
            Select::make('status')->options([
                'active' => 'Active',
                'under_maintenance' => 'Under Maintenance',
                'retired' => 'Retired',
            ])->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('machine_code')->searchable()->sortable(),
                TextColumn::make('machine_type')->searchable(),
                TextColumn::make('brand'),
                TextColumn::make('qr_token')->copyable(),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMachines::route('/'),
        ];
    }
}
