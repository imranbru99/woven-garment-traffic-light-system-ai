<?php

namespace App\Filament\Resources;

use App\Actions\Alerts\AcknowledgeAlertAction;
use App\Actions\Alerts\RecordCorrectiveAction;
use App\Enums\AlertStatus;
use App\Enums\RootCauseCategory;
use App\Filament\Resources\AlertResource\Pages;
use App\Models\Alert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AlertResource extends Resource
{
    protected static ?string $model = Alert::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static string|UnitEnum|null $navigationGroup = 'Quality Control';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime('d M H:i')->sortable(),
                TextColumn::make('line.code')->label('Line')->sortable(),
                TextColumn::make('workstation.code')->label('Workstation')->searchable(),
                TextColumn::make('alert_type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('escalation_level')->label('Level')->formatStateUsing(fn (int $state): string => "L{$state}"),
                TextColumn::make('message')->limit(60)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->options(AlertStatus::class),
            ])
            ->recordActions([
                Action::make('acknowledge')
                    ->label('Acknowledge')
                    ->icon('heroicon-o-check')
                    ->color('warning')
                    ->visible(fn (Alert $record): bool => in_array($record->status, [AlertStatus::Open, AlertStatus::Escalated], true))
                    ->action(function (Alert $record): void {
                        app(AcknowledgeAlertAction::class)->execute($record, auth()->user());
                        Notification::make()->title('Alert acknowledged')->success()->send();
                    }),
                Action::make('log_capa')
                    ->label('Log Root Cause / CAPA')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('primary')
                    ->visible(fn (Alert $record): bool => $record->inline_inspection_id !== null && $record->status !== AlertStatus::Resolved)
                    ->form([
                        Select::make('root_cause_category')->options(RootCauseCategory::class)->required(),
                        Textarea::make('root_cause_notes')->label('Root Cause Details')->required(),
                        Textarea::make('action_taken')->label('Corrective Action Taken')->required(),
                        Toggle::make('requires_retraining')->label('Recommend Operator Retraining'),
                        Toggle::make('create_maintenance_ticket')->label('Raise Maintenance Ticket'),
                    ])
                    ->action(function (Alert $record, array $data): void {
                        app(RecordCorrectiveAction::class)->execute($record->inlineInspection, auth()->user(), [
                            ...$data,
                            'alert_id' => $record->id,
                        ]);
                        Notification::make()->title('CAPA logged — workstation ready for re-inspection')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAlerts::route('/')];
    }
}
