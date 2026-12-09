<?php

namespace App\Filament\Resources;

use App\Enums\GarmentType;
use App\Filament\Resources\StyleResource\Pages;
use App\Models\Style;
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

class StyleResource extends Resource
{
    protected static ?string $model = Style::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('buyer_id')->relationship('buyer', 'name')->required()->searchable()->preload(),
            TextInput::make('style_no')->required()->maxLength(64),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('garment_type')->options(GarmentType::class)->required(),
            TextInput::make('smv')->numeric()->required()->default(18.00)->label('SMV (Minutes)'),
            TextInput::make('season')->maxLength(32),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('style_no')->searchable()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('buyer.name')->label('Buyer')->sortable(),
                TextColumn::make('garment_type')->badge(),
                TextColumn::make('smv')->label('SMV'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStyles::route('/'),
        ];
    }
}
