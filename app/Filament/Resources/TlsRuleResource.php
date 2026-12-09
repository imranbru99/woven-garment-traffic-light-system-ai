<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TlsRuleResource\Pages;
use App\Models\TlsRule;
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

class TlsRuleResource extends Resource
{
    protected static ?string $model = TlsRule::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Hardware';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('buyer_id')->relationship('buyer', 'name')->searchable()->preload()->placeholder('Factory Default (All Buyers)'),
            Select::make('style_id')->relationship('style', 'style_no')->searchable()->preload()->placeholder('All Styles'),
            TextInput::make('sample_size')->numeric()->default(7)->required()->minValue(1),
            TextInput::make('yellow_min_defective')->numeric()->default(1)->required()->minValue(1),
            TextInput::make('red_min_defective')->numeric()->default(2)->required()->minValue(1),
            Toggle::make('critical_defect_triggers_red')->default(true),
            TextInput::make('required_rounds_per_day')->numeric()->default(4)->required()->minValue(1),
            TextInput::make('green_recheck_minutes')->numeric()->default(120)->required(),
            TextInput::make('yellow_recheck_minutes')->numeric()->default(45)->required(),
            TextInput::make('red_recheck_minutes')->numeric()->default(20)->required(),
            TextInput::make('repeated_red_threshold')->numeric()->default(2)->required(),
            TextInput::make('repeated_red_window_hours')->numeric()->default(24)->required(),
            TextInput::make('escalation_l1_minutes')->numeric()->default(15)->required(),
            TextInput::make('escalation_l2_minutes')->numeric()->default(30)->required(),
            Toggle::make('require_capa_before_red_release')->default(true),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('buyer.name')->placeholder('Factory Default'),
                TextColumn::make('style.style_no')->placeholder('All Styles'),
                TextColumn::make('sample_size')->label('Sample'),
                TextColumn::make('yellow_min_defective')->label('Yellow ≥'),
                TextColumn::make('red_min_defective')->label('Red ≥'),
                TextColumn::make('required_rounds_per_day')->label('Rounds/Day'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTlsRules::route('/'),
        ];
    }
}
