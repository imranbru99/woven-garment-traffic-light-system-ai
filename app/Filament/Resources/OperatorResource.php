<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OperatorResource\Pages;
use App\Models\Operator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OperatorResource extends Resource
{
    protected static ?string $model = Operator::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('employee_code')->required()->maxLength(48),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('grade')->options(['A+' => 'A+', 'A' => 'A', 'B' => 'B', 'C' => 'C', 'Trainee' => 'Trainee']),
            Select::make('default_line_id')->relationship('defaultLine', 'name')->searchable()->preload(),
            DatePicker::make('joined_at'),
            Select::make('status')->options(['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive'])->default('active')->required(),
            Toggle::make('retraining_recommended')->label('Retraining Recommended'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('grade')->badge(),
                TextColumn::make('defaultLine.code')->label('Line'),
                TextColumn::make('qr_token')->label('QR Token')->copyable(),
                IconColumn::make('retraining_recommended')->boolean()->label('Retrain?'),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('qr_card')
                    ->label('QR Card')
                    ->icon('heroicon-o-qr-code')
                    ->url(fn (Operator $record): string => route('exports.operator-qr', $record), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageOperators::route('/'),
        ];
    }
}
