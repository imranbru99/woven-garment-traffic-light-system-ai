<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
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

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('buyer_id')->relationship('buyer', 'name')->required()->searchable()->preload(),
            Select::make('style_id')->relationship('style', 'style_no')->required()->searchable()->preload(),
            TextInput::make('po_number')->required()->maxLength(64),
            TextInput::make('total_qty')->numeric()->required()->minValue(1),
            DatePicker::make('shipment_date'),
            Select::make('status')->options([
                'planned' => 'Planned',
                'running' => 'Running',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ])->default('running')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('po_number')->searchable()->sortable(),
                TextColumn::make('buyer.name')->label('Buyer'),
                TextColumn::make('style.style_no')->label('Style'),
                TextColumn::make('total_qty')->numeric(),
                TextColumn::make('shipment_date')->date(),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageOrders::route('/')];
    }
}
