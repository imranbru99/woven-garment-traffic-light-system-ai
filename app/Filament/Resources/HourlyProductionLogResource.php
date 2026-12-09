<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HourlyProductionLogResource\Pages;
use App\Models\HourlyProductionLog;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class HourlyProductionLogResource extends Resource
{
    protected static ?string $model = HourlyProductionLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Production & Maintenance';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('line_id')->relationship('line', 'name')->required()->searchable()->preload(),
            Select::make('order_id')->relationship('order', 'po_number')->searchable()->preload(),
            Select::make('style_id')->relationship('style', 'style_no')->searchable()->preload(),
            DatePicker::make('production_date')->default(today())->required(),
            TextInput::make('hour_slot')->numeric()->minValue(1)->maxValue(14)->required(),
            TextInput::make('target_qty')->numeric()->required(),
            TextInput::make('actual_qty')->numeric()->required(),
            TextInput::make('present_operators')->numeric()->default(30)->required(),
            TextInput::make('working_minutes')->numeric()->default(60)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('production_date', 'desc')
            ->columns([
                TextColumn::make('production_date')->date()->sortable(),
                TextColumn::make('line.code')->label('Line')->sortable(),
                TextColumn::make('hour_slot')->label('Hr'),
                TextColumn::make('target_qty')->label('Target'),
                TextColumn::make('actual_qty')->label('Actual'),
                TextColumn::make('present_operators')->label('Ops'),
                TextColumn::make('efficiency_pct')->label('Eff %')->suffix('%')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHourlyProductionLogs::route('/')];
    }
}
