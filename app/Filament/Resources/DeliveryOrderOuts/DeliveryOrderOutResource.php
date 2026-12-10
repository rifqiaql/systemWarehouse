<?php

namespace App\Filament\Resources\DeliveryOrderOuts;

use App\Filament\Resources\DeliveryOrderOuts\Pages\CreateDeliveryOrderOut;
use App\Filament\Resources\DeliveryOrderOuts\Pages\EditDeliveryOrderOut;
use App\Filament\Resources\DeliveryOrderOuts\Pages\ListDeliveryOrderOuts;
use App\Filament\Resources\DeliveryOrderOuts\Schemas\DeliveryOrderOutForm;
use App\Filament\Resources\DeliveryOrderOuts\Tables\DeliveryOrderOutsTable;
use App\Models\DeliveryOrderOut;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeliveryOrderOutResource extends Resource
{
    protected static ?string $model = DeliveryOrderOut::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;
    protected static string|UnitEnum|null $navigationGroup = 'Transaksi Logistik';
    protected static ?string $navigationLabel = 'Surat Jalan Keluar (DO Out)';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'do_number';

    public static function form(Schema $schema): Schema
    {
        return DeliveryOrderOutForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveryOrderOutsTable::configure($table);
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
            'index' => ListDeliveryOrderOuts::route('/'),
            'create' => CreateDeliveryOrderOut::route('/create'),
            'edit' => EditDeliveryOrderOut::route('/{record}/edit'),
        ];
    }
}
