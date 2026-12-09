<?php

namespace App\Filament\Resources;

use App\Actions\Maintenance\UpdateTicketLifecycleAction;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Filament\Resources\MaintenanceTicketResource\Pages;
use App\Models\MaintenanceTicket;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MaintenanceTicketResource extends Resource
{
    protected static ?string $model = MaintenanceTicket::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench';

    protected static string|UnitEnum|null $navigationGroup = 'Production & Maintenance';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('line_id')->relationship('line', 'name')->required()->searchable()->preload(),
            Select::make('workstation_id')->relationship('workstation', 'code')->required()->searchable()->preload(),
            Select::make('machine_id')->relationship('machine', 'machine_code')->required()->searchable()->preload(),
            Select::make('priority')->options(MaintenancePriority::class)->default(MaintenancePriority::High)->required(),
            TextInput::make('issue_summary')->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('issue_details')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('reported_at', 'desc')
            ->columns([
                TextColumn::make('ticket_no')->searchable()->sortable(),
                TextColumn::make('line.code')->label('Line'),
                TextColumn::make('workstation.code')->label('WS'),
                TextColumn::make('machine.machine_code')->label('Machine')->searchable(),
                TextColumn::make('priority')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('response_time_minutes')->label('Resp (m)')->placeholder('-'),
                TextColumn::make('repair_time_minutes')->label('Repair (m)')->placeholder('-'),
                TextColumn::make('reported_at')->dateTime('d M H:i'),
            ])
            ->filters([
                SelectFilter::make('status')->options(MaintenanceStatus::class),
            ])
            ->recordActions([
                Action::make('respond')
                    ->label('Start Repair')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->visible(fn (MaintenanceTicket $record): bool => in_array($record->status, [MaintenanceStatus::Open, MaintenanceStatus::Assigned], true))
                    ->action(function (MaintenanceTicket $record): void {
                        app(UpdateTicketLifecycleAction::class)->respond($record, auth()->id());
                        Notification::make()->title("Ticket {$record->ticket_no} in progress")->success()->send();
                    }),
                Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (MaintenanceTicket $record): bool => ! in_array($record->status, [MaintenanceStatus::Resolved, MaintenanceStatus::Closed], true))
                    ->form([
                        Textarea::make('resolution_notes')->required(),
                        TextInput::make('parts_used')->label('Spare Parts Used'),
                    ])
                    ->action(function (MaintenanceTicket $record, array $data): void {
                        app(UpdateTicketLifecycleAction::class)->resolve($record, $data['resolution_notes'], $data['parts_used'] ?? null);
                        Notification::make()->title("Ticket {$record->ticket_no} resolved & machine restored")->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMaintenanceTickets::route('/')];
    }
}
