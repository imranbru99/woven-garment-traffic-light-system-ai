<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InlineInspectionResource\Pages;
use App\Models\InlineInspection;
use App\Models\InspectionAuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InlineInspectionResource extends Resource
{
    protected static ?string $model = InlineInspection::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Quality Control';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime('d M H:i')->sortable(),
                TextColumn::make('line.code')->label('Line')->sortable(),
                TextColumn::make('workstation.code')->label('WS')->searchable(),
                TextColumn::make('operator.name')->label('Operator')->searchable(),
                TextColumn::make('inspection_type')->badge(),
                TextColumn::make('checked_pieces')->label('Checked'),
                TextColumn::make('defective_pieces')->label('Defective'),
                IconColumn::make('has_critical_defect')->boolean()->label('Critical'),
                TextColumn::make('computed_status')->badge()->label('Result'),
                TextColumn::make('inspector.name')->label('QC'),
            ])
            ->recordActions([
                Action::make('audit_note')
                    ->label('Add Audit Note')
                    ->icon('heroicon-o-document-text')
                    ->form([
                        Textarea::make('reason')->label('Correction / Audit Note (does NOT alter status)')->required(),
                    ])
                    ->action(function (InlineInspection $record, array $data): void {
                        InspectionAuditLog::withoutGlobalScopes()->create([
                            'factory_id' => $record->factory_id,
                            'auditable_type' => InlineInspection::class,
                            'auditable_id' => $record->id,
                            'action' => 'correction_note',
                            'actor_id' => auth()->id(),
                            'reason' => $data['reason'],
                            'payload' => ['computed_status' => $record->computed_status->value],
                        ]);
                        Notification::make()->title('Immutable audit log entry recorded.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageInlineInspections::route('/')];
    }
}
