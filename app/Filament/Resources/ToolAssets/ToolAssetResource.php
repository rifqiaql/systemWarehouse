<?php

namespace App\Filament\Resources\ToolAssets;

use App\Filament\Resources\ToolAssets\Pages\CreateToolAsset;
use App\Filament\Resources\ToolAssets\Pages\EditToolAsset;
use App\Filament\Resources\ToolAssets\Pages\ListToolAssets;
use App\Filament\Resources\ToolAssets\Schemas\ToolAssetForm;
use App\Filament\Resources\ToolAssets\Tables\ToolAssetsTable;
use App\Models\ToolAsset;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ToolAssetResource extends Resource
{
    protected static ?string $model = ToolAsset::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Tool & Machine Assets';
    protected static ?int $navigationSort = 5;
    protected static ?string $recordTitleAttribute = 'asset_tag';

    public static function form(Schema $schema): Schema
    {
        return ToolAssetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ToolAssetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('ownership_type', 'owned');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListToolAssets::route('/'),
            'create' => CreateToolAsset::route('/create'),
            'edit' => EditToolAsset::route('/{record}/edit'),
        ];
    }
}
