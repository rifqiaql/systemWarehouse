<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Tables;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DeliveryOrderReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('return_number')
                    ->label('No. DO Return')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('deliveryOrderOut.do_number')
                    ->label('Ref. DO Out')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('destinationWarehouse.name')
                    ->label('Gudang Penerima')
                    ->sortable(),
                TextColumn::make('sender_name')
                    ->label('Pengirim (Site)')
                    ->searchable(),
                TextColumn::make('return_date')
                    ->label('Tgl Kembali')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tool_items_count')
                    ->label('Unit Alat')
                    ->counts('toolItems')
                    ->badge()
                    ->color('success'),
                TextColumn::make('consumable_items_count')
                    ->label('Material Sisa')
                    ->counts('consumableItems')
                    ->badge()
                    ->color('info'),
                TextColumn::make('receiver.name')
                    ->label('Penerima Gudang')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('destination_warehouse_id')
                    ->label('Gudang Penerima')
                    ->relationship('destinationWarehouse', 'name'),
            ])
            ->recordActions([
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn ($record) => route('pdf.delivery-order-return', $record))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('return_date', 'desc');
    }
}
