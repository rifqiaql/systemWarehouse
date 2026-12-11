<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeliveryOrdersOutRelationManager extends RelationManager
{
    protected static string $relationship = 'deliveryOrdersOut';
    protected static ?string $title = 'Histori Surat Jalan Keluar';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('do_number')
                    ->label('No. Surat Jalan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('project_sequence')
                    ->label('Urutan DO')
                    ->formatStateUsing(fn (?int $state): string => $state ? "DO ke-{$state}" : '-')
                    ->sortable(),
                TextColumn::make('sourceWarehouse.name')
                    ->label('Gudang Asal'),
                TextColumn::make('recipient_name')
                    ->label('Penerima'),
                TextColumn::make('do_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dispatched' => 'warning',
                        'partially_returned' => 'info',
                        'fully_returned' => 'success',
                        'closed' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dispatched' => 'Terkirim (Di Site)',
                        'partially_returned' => 'Kembali Sebagian',
                        'fully_returned' => 'Kembali Lengkap',
                        'closed' => 'Selesai (Pemakaian Dicatat)',
                        default => $state,
                    }),
                TextColumn::make('tool_items_count')
                    ->label('Alat')
                    ->counts('toolItems'),
                TextColumn::make('consumable_items_count')
                    ->label('Material')
                    ->counts('consumableItems'),
            ])
            ->defaultSort('do_date', 'desc');
    }
}
