<?php

namespace App\Filament\Widgets;

use App\Models\Item;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CriticalConsumablesWidget extends TableWidget
{
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Peringatan: Stok Material Kritis (Perlu Restock)')
            ->description('Material consumable yang total stoknya di seluruh gudang berada di bawah batas minimum')
            ->query(
                Item::query()
                    ->where('type', 'consumable')
                    ->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM consumable_stocks WHERE consumable_stocks.item_id = items.id) < items.minimum_stock')
            )
            ->columns([
                TextColumn::make('item_code')
                    ->label('Kode Item')
                    ->weight('bold'),
                TextColumn::make('name')
                    ->label('Nama Material / Consumable'),
                TextColumn::make('unit')
                    ->label('Satuan'),
                TextColumn::make('total_stock')
                    ->label('Total Stok Saat Ini')
                    ->badge()
                    ->color('danger')
                    ->getStateUsing(fn ($record) => $record->total_stock),
                TextColumn::make('minimum_stock')
                    ->label('Batas Min. Stok')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('deficit')
                    ->label('Defisit (Kekurangan)')
                    ->badge()
                    ->color('warning')
                    ->getStateUsing(fn ($record) => ($record->minimum_stock - $record->total_stock) . ' ' . $record->unit),
            ])
            ->paginated([5, 10, 25])
            ->emptyStateHeading('Semua Stok Aman')
            ->emptyStateDescription('Tidak ada material consumable yang berada di bawah batas minimum.');
    }
}
