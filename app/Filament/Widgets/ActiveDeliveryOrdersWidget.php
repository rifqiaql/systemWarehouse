<?php

namespace App\Filament\Widgets;

use App\Models\DeliveryOrderOut;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ActiveDeliveryOrdersWidget extends TableWidget
{
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daftar Pengiriman DO Aktif (Barang Masih di Lapangan)')
            ->description('Surat Jalan Keluar yang belum dikembalikan atau baru dikembalikan sebagian')
            ->query(
                DeliveryOrderOut::query()
                    ->whereIn('status', ['dispatched', 'partially_returned'])
                    ->with(['sourceWarehouse', 'project', 'consumableItems.item'])
                    ->latest('do_date')
            )
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('do_number')
                    ->label('No. Surat Jalan')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('sourceWarehouse.name')
                    ->label('Gudang Asal'),
                TextColumn::make('project.name')
                    ->label('Proyek Tujuan'),
                TextColumn::make('delivery_location')
                    ->label('Lokasi Tujuan')
                    ->limit(35),
                TextColumn::make('recipient_name')
                    ->label('PIC Penerima'),
                TextColumn::make('do_date')
                    ->label('Tgl Kirim')
                    ->date('d M Y'),
                TextColumn::make('status')
                    ->label('Status DO')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dispatched' => 'warning',
                        'partially_returned' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dispatched' => 'Terkirim (Di Site)',
                        'partially_returned' => 'Kembali Sebagian',
                        default => $state,
                    }),
                TextColumn::make('quantity_on_site')
                    ->label('Qty di Site')
                    ->badge()
                    ->color('primary')
                    ->getStateUsing(fn ($record) => $record->consumableItems->sum(fn ($item) => max(0, $item->qty_dispatched - $item->qty_returned))),
            ])
            ->recordActions([
                Action::make('print_pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn ($record) => route('pdf.delivery-order-out', $record))
                    ->openUrlInNewTab(),
            ])
            ->paginated([5, 10, 25])
            ->emptyStateHeading('Tidak Ada Pengiriman Aktif')
            ->emptyStateDescription('Seluruh Surat Jalan Keluar sudah kembali lengkap.');
    }
}
