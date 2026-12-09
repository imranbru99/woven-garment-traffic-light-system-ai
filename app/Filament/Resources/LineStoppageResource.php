<?php

namespace App\Filament\Resources;

use App\Actions\Production\RecordLineStoppageAction;
use App\Enums\StoppageReason;
use App\Filament\Resources\LineStoppageResource\Pages;
use App\Models\LineStoppage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LineStoppageResource extends Resource
{
    protected static ?string $model = LineStoppage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-pause-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Production & Maintenance';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('line_id')->relationship('line', 'name')->required()->searchable()->preload(),
            Select::make('reason_category')->options(StoppageReason::class)->required(),
            DateTimePicker::make('started_at')->default(now())->required(),
            TextInput::make('affected_operators')->numeric()->default(1)->required(),
            Textarea::make('reason_details')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('started_at', 'desc')
            ->columns([
                TextColumn::make('line.code')->label('Line')->sortable(),
                TextColumn::make('reason_category')->badge(),
                TextColumn::make('started_at')->dateTime('d M H:i'),
                TextColumn::make('ended_at')->dateTime('d M H:i')->placeholder('Ongoing'),
                TextColumn::make('duration_minutes')->label('Downtime (m)')->placeholder('Ongoing'),
                TextColumn::make('affected_operators')->label('Ops'),
            ])
            ->recordActions([
                Action::make('end_stoppage')
                    ->label('Resume Line')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (LineStoppage $record): bool => $record->ended_at === null)
                    ->action(function (LineStoppage $record): void {
                        app(RecordLineStoppageAction::class)->resolve($record, auth()->id());
                        Notification::make()->title('Line stoppage closed and downtime recorded')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageLineStoppages::route('/')];
    }
}
