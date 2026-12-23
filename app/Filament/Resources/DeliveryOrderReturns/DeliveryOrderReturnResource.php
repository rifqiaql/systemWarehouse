<?php

namespace App\Filament\Resources\DeliveryOrderReturns;

use App\Filament\Resources\DeliveryOrderReturns\Pages\CreateDeliveryOrderReturn;
use App\Filament\Resources\DeliveryOrderReturns\Pages\EditDeliveryOrderReturn;
use App\Filament\Resources\DeliveryOrderReturns\Pages\ListDeliveryOrderReturns;
use App\Filament\Resources\DeliveryOrderReturns\Schemas\DeliveryOrderReturnForm;
use App\Filament\Resources\DeliveryOrderReturns\Tables\DeliveryOrderReturnsTable;
use App\Models\DeliveryOrderReturn;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeliveryOrderReturnResource extends Resource
{
    protected static ?string $model = DeliveryOrderReturn::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;
    protected static string|UnitEnum|null $navigationGroup = 'Transaksi Logistik';
    protected static ?string $navigationLabel = 'Pengembalian Barang (DO Return)';
    protected static ?int $navigationSort = 2;
    protected static ?string $recordTitleAttribute = 'return_number';

    public static function canCreate(): bool
    {
        return parent::canCreate() && DeliveryOrderReturn::arrivalSchemaReady();
    }

    public static function form(Schema $schema): Schema
    {
        return DeliveryOrderReturnForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveryOrderReturnsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveryOrderReturns::route('/'),
            'create' => CreateDeliveryOrderReturn::route('/create'),
            'edit' => EditDeliveryOrderReturn::route('/{record}/edit'),
        ];
    }
}
