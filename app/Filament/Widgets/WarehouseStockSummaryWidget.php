<?php

namespace App\Filament\Widgets;

use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class WarehouseStockSummaryWidget extends TableWidget
{
    protected static ?int $sort = 5;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table->heading('Ringkasan Stok per Gudang')
            ->query(Warehouse::query()
                ->withSum(['consumableStocks as good_quantity' => fn ($q) => $q->where('condition', 'good')], 'quantity')
                ->withSum(['consumableStocks as damaged_quantity' => fn ($q) => $q->where('condition', 'damaged')], 'quantity')
                ->addSelect(['item_types_count' => DB::table('consumable_stocks')
                    ->selectRaw('COUNT(DISTINCT item_id)')
                    ->whereColumn('warehouse_id', 'warehouses.id')
                    ->where('quantity', '>', 0)])
                ->orderBy('code'))
            ->columns([
                TextColumn::make('code')->label('Kode')->weight('bold'),
                TextColumn::make('name')->label('Gudang'),
                TextColumn::make('good_quantity')->label('Stok Baik')->numeric()->badge()->color('success'),
                TextColumn::make('damaged_quantity')->label('Stok Rusak')->numeric()->badge()->color('danger'),
                TextColumn::make('item_types_count')->label('Jenis Item')->numeric(),
            ])->paginated(false);
    }
}
