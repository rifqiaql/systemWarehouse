<?php

namespace App\Filament\Widgets;

use App\Models\Item;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CriticalConsumablesWidget extends TableWidget
{
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Item::query()->where('minimum_stock', '>', 0)->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Stok Kritis')
            ->description('Item di bawah batas minimum. Defisit dihitung dari stok baik seluruh gudang.')
            ->query(
                Item::query()
                    ->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM consumable_stocks WHERE consumable_stocks.item_id = items.id AND consumable_stocks.condition = ?) < items.minimum_stock', ['good'])
            )
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('item_code')
                    ->label('Kode Item')
                    ->weight('bold'),
                TextColumn::make('name')
                    ->label('Nama Barang'),
                TextColumn::make('type')->label('Kategori')->badge(),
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
            ->emptyStateDescription('Tidak ada barang yang berada di bawah batas minimum.');
    }
}
