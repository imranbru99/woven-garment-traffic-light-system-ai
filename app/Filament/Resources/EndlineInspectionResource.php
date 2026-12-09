<?php

namespace App\Filament\Resources;

use App\Enums\EndlineResult;
use App\Filament\Resources\EndlineInspectionResource\Pages;
use App\Models\EndlineInspection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class EndlineInspectionResource extends Resource
{
    protected static ?string $model = EndlineInspection::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|UnitEnum|null $navigationGroup = 'Quality Control';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('inspected_at', 'desc')
            ->columns([
                TextColumn::make('inspected_at')->dateTime('d M H:i')->sortable(),
                TextColumn::make('line.code')->label('Line')->sortable(),
                TextColumn::make('order.po_number')->label('PO')->searchable(),
                TextColumn::make('style.style_no')->label('Style'),
                TextColumn::make('result')->badge(),
                TextColumn::make('defect_count')->label('Defects'),
                IconColumn::make('is_recheck')->boolean()->label('Recheck'),
                TextColumn::make('inspector.name')->label('QC'),
            ])
            ->filters([
                SelectFilter::make('result')->options(EndlineResult::class),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageEndlineInspections::route('/')];
    }
}
