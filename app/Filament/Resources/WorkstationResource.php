<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkstationResource\Pages;
use App\Models\Workstation;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class WorkstationResource extends Resource
{
    protected static ?string $model = Workstation::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('line_id')->relationship('line', 'name')->required()->searchable()->preload(),
            TextInput::make('code')->required()->maxLength(32),
            TextInput::make('sequence_no')->numeric()->required()->default(1),
            TextInput::make('grid_row')->numeric()->default(1),
            TextInput::make('grid_col')->numeric()->default(1),
            Select::make('machine_id')->relationship('machine', 'machine_code')->searchable()->preload(),
            Select::make('current_operator_id')->relationship('currentOperator', 'name')->searchable()->preload(),
            Select::make('current_operation_id')->relationship('currentOperation', 'name')->searchable()->preload(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('line.code')->label('Line')->sortable(),
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('sequence_no')->sortable(),
                TextColumn::make('machine.machine_code')->label('Machine'),
                TextColumn::make('currentOperator.name')->label('Operator')->searchable(),
                TextColumn::make('currentOperation.name')->label('Operation')->limit(24),
                TextColumn::make('current_status')->badge(),
                TextColumn::make('consecutive_reds')->label('Reds'),
            ])
            ->filters([
                SelectFilter::make('line_id')->relationship('line', 'name')->label('Line'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageWorkstations::route('/'),
        ];
    }
}
