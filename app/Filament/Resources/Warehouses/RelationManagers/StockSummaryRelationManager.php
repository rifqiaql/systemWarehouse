<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use App\Models\Item;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StockSummaryRelationManager extends RelationManager
{
    protected static string $relationship = 'consumableStocks';
    protected static ?string $title = 'Ringkasan Stok';

    public function table(Table $table): Table
    {
        $warehouseId = (int) $this->getOwnerRecord()->getKey();

        $stockTotal = fn (string $condition) => DB::table('consumable_stocks')
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('item_id', 'items.id')
            ->where('warehouse_id', $warehouseId)
            ->where('condition', $condition);

        return $table
            ->query(Item::query()
                ->whereHas('consumableStocks', fn (Builder $query) => $query->where('warehouse_id', $warehouseId)->where('quantity', '>', 0))
                ->addSelect([
                    'good_quantity' => $stockTotal('good'),
                    'damaged_quantity' => $stockTotal('damaged'),
                    'location_count' => DB::table('consumable_stocks')->selectRaw('COUNT(DISTINCT storage_location)')
                        ->whereColumn('item_id', 'items.id')->where('warehouse_id', $warehouseId)->where('quantity', '>', 0),
                ])
                ->orderBy('item_code'))
            ->heading('Ringkasan Stok Barang')
            ->description('Satu baris per item. Buka tab Rincian Saldo untuk melihat sublokasi, kondisi, dan melakukan tindakan stok.')
            ->columns([
                TextColumn::make('item_code')->label('Kode Item')->searchable()->sortable()->weight('bold'),
                TextColumn::make('name')->label('Nama Barang')->searchable()->sortable()->wrap(),
                TextColumn::make('type')->label('Kategori')->badge()->formatStateUsing(fn (?string $state) => match ($state) {
                    'tools' => 'Tools', 'machinery' => 'Machinery', 'consumable' => 'Consumable', 'sparepart' => 'Sparepart', default => $state ?? '-',
                }),
                TextColumn::make('good_quantity')->label('Baik')->numeric()->badge()->color('success'),
                TextColumn::make('damaged_quantity')->label('Rusak')->numeric()->badge()->color(fn ($state) => (int) $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('total_quantity')->label('Total')->numeric()->getStateUsing(fn (Item $record): int => (int) $record->good_quantity + (int) $record->damaged_quantity),
                TextColumn::make('unit')->label('Satuan'),
                TextColumn::make('location_count')->label('Sublokasi')->numeric(),
                TextColumn::make('minimum_stock')->label('Min. Stok')->numeric(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Kategori')->options([
                    'tools' => 'Tools', 'machinery' => 'Machinery', 'consumable' => 'Consumable', 'sparepart' => 'Sparepart',
                ]),
            ])
            ->defaultSort('item_code')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }
}
