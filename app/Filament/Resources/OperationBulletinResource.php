<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OperationBulletinResource\Pages;
use App\Models\OperationBulletin;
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

class OperationBulletinResource extends Resource
{
    protected static ?string $model = OperationBulletin::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('style_id')->relationship('style', 'style_no')->required()->searchable()->preload(),
            TextInput::make('operation_code')->required()->maxLength(32),
            TextInput::make('name')->required()->maxLength(255)->label('Operation (EN)'),
            TextInput::make('name_bn')->maxLength(255)->label('Operation (বাংলা)'),
            TextInput::make('sequence_no')->numeric()->required()->default(1),
            TextInput::make('machine_type')->maxLength(64),
            TextInput::make('smv')->numeric()->required()->default(0.50),
            Toggle::make('is_critical_operation')->label('Critical Operation'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('style.style_no')->label('Style')->sortable(),
                TextColumn::make('sequence_no')->sortable(),
                TextColumn::make('operation_code')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('machine_type'),
                TextColumn::make('smv'),
                IconColumn::make('is_critical_operation')->boolean()->label('Critical'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageOperationBulletins::route('/')];
    }
}
