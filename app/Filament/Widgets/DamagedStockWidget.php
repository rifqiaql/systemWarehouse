<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithWarehouseDashboardFilters;
use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Models\ConsumableStock;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class DamagedStockWidget extends TableWidget
{
    use InteractsWithWarehouseDashboardFilters;

    protected static ?int $sort = 6;
    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        $query = ConsumableStock::query()->with(['item', 'warehouse'])
            ->where('condition', 'damaged')->where('quantity', '>', 0)->orderByDesc('quantity');
        $this->applyDashboardWarehouseFilter($query);

        return $table->heading('Stok Rusak')
            ->description('Maksimal 5 saldo rusak aktif dengan jumlah terbesar.')
            ->query($query->limit(5))
            ->columns([
                TextColumn::make('item.item_code')->label('Kode Item')->weight('bold'),
                TextColumn::make('item.name')->label('Barang'),
                TextColumn::make('item.type')->label('Kategori')->badge(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('storage_location')->label('Lokasi')->placeholder('Umum'),
                TextColumn::make('quantity')->label('Qty Rusak')->badge()->color('danger'),
                TextColumn::make('item.unit')->label('Satuan'),
            ])->paginated(false)
            ->headerActions([
                Action::make('warehouses')->label('Buka Gudang')->url(WarehouseResource::getUrl('index'))->color('gray'),
            ])
            ->emptyStateHeading('Tidak ada stok rusak')
            ->emptyStateDescription('Belum ada stok rusak yang perlu ditindaklanjuti.');
    }
}
