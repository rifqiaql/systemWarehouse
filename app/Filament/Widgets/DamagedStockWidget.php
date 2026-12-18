<?php

namespace App\Filament\Widgets;

use App\Models\ConsumableStock;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class DamagedStockWidget extends TableWidget
{
    protected static ?int $sort = 6;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table->heading('Stok Rusak yang Perlu Ditindaklanjuti')
            ->query(ConsumableStock::query()->with(['item', 'warehouse'])->where('condition', 'damaged')->where('quantity', '>', 0)->orderByDesc('quantity'))
            ->columns([
                TextColumn::make('item.item_code')->label('Kode Item')->weight('bold'),
                TextColumn::make('item.name')->label('Barang'),
                TextColumn::make('item.type')->label('Kategori')->badge(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('storage_location')->label('Lokasi')->placeholder('Umum'),
                TextColumn::make('quantity')->label('Qty Rusak')->badge()->color('danger'),
                TextColumn::make('item.unit')->label('Satuan'),
            ])->paginated([5, 10])->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tidak ada stok rusak')
            ->emptyStateDescription('Belum ada stok rusak yang perlu ditindaklanjuti.');
    }
}
