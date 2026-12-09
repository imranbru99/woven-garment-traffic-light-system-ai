<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LineResource\Pages;
use App\Models\Line;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LineResource extends Resource
{
    protected static ?string $model = Line::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('floor_id')->relationship('floor', 'name')->required()->searchable()->preload(),
            TextInput::make('code')->required()->maxLength(32),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('line_chief_id')->relationship('lineChief', 'name')->searchable()->preload(),
            Select::make('supervisor_id')->relationship('supervisor', 'name')->searchable()->preload(),
            TextInput::make('layout_columns')->numeric()->default(6)->minValue(2)->maxValue(12),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('floor.name')->label('Floor')->sortable(),
                TextColumn::make('lineChief.name')->label('Line Chief'),
                TextColumn::make('supervisor.name')->label('Supervisor'),
                TextColumn::make('workstations_count')->counts('workstations')->label('Workstations'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLines::route('/'),
        ];
    }
}
