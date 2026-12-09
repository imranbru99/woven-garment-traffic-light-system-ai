<?php

namespace App\Filament\Resources;

use App\Enums\DefectCategory;
use App\Enums\DefectSeverity;
use App\Filament\Resources\DefectTypeResource\Pages;
use App\Models\DefectType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DefectTypeResource extends Resource
{
    protected static ?string $model = DefectType::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->maxLength(24),
            TextInput::make('name')->required()->maxLength(255)->label('Name (English)'),
            TextInput::make('name_bn')->maxLength(255)->label('Name (বাংলা)'),
            Select::make('category')->options(DefectCategory::class)->required(),
            Select::make('severity')->options(DefectSeverity::class)->required(),
            Textarea::make('description')->columnSpanFull(),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('name_bn')->label('বাংলা'),
                TextColumn::make('category')->badge(),
                TextColumn::make('severity')->badge(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('severity')->options(DefectSeverity::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageDefectTypes::route('/'),
        ];
    }
}
