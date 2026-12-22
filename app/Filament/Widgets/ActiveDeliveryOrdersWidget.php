<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use App\Filament\Widgets\Concerns\InteractsWithWarehouseDashboardFilters;
use App\Models\DeliveryOrderOut;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;

class ActiveDeliveryOrdersWidget extends TableWidget
{
    use InteractsWithWarehouseDashboardFilters;

    protected static ?int $sort = 5;
    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return Gate::allows('viewAny', DeliveryOrderOut::class);
    }

    public function table(Table $table): Table
    {
        $returnableLines = fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery->whereIn('type', ['tools', 'machinery']));
        $query = DeliveryOrderOut::query()
            ->whereIn('status', ['in_transit', 'arrived', 'dispatched', 'partially_returned'])
            ->whereHas('consumableItems', fn ($lineQuery) => $returnableLines($lineQuery)->whereColumn('qty_returned', '<', 'qty_dispatched'))
            ->withSum(['consumableItems as returnable_dispatched_quantity' => $returnableLines], 'qty_dispatched')
            ->withSum(['consumableItems as returnable_returned_quantity' => $returnableLines], 'qty_returned')
            ->with(['sourceWarehouse', 'project', 'consumableItems.item'])
            ->latest('do_date');
        $this->applyDashboardWarehouseFilter($query, 'source_warehouse_id');

        return $table
            ->heading('Perlu Perhatian · DO Menunggu Pengembalian')
            ->description('Hanya DO dengan Tools/Machinery yang masih menunggu kembali.')
            ->query($query->limit(5))
            ->columns([
                TextColumn::make('do_number')
                    ->label('No. DO')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('sourceWarehouse.name')
                    ->label('Gudang')
                    ->toggleable(),
                TextColumn::make('project.name')
                    ->label('Proyek / Tujuan')
                    ->formatStateUsing(fn (?string $state, DeliveryOrderOut $record): string => $state ?: ($record->delivery_location ?: '-')),
                TextColumn::make('delivery_location')
                    ->label('Lokasi')
                    ->limit(25)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('do_date')
                    ->label('Tanggal Kirim')
                    ->date('d M Y'),
                TextColumn::make('status')
                    ->label('Status Kembali')
                    ->badge()
                    ->color(fn (DeliveryOrderOut $record): string => (int) $record->returnable_returned_quantity > 0 ? 'info' : 'warning')
                    ->formatStateUsing(fn (string $state, DeliveryOrderOut $record): string => (int) $record->returnable_returned_quantity > 0 ? 'Kembali Sebagian' : 'Belum Kembali'),
                TextColumn::make('returnable_qty_left')
                    ->label('Qty Belum Kembali')
                    ->badge()
                    ->color('warning')
                    ->getStateUsing(fn (DeliveryOrderOut $record): int => max(0, (int) $record->returnable_dispatched_quantity - (int) $record->returnable_returned_quantity)),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->infolist([
                        Section::make('Informasi Surat Jalan')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('do_number')->label('Nomor DO'),
                                TextEntry::make('do_date')->label('Tanggal Kirim')->date('d M Y'),
                                TextEntry::make('sourceWarehouse.name')->label('Gudang Asal'),
                                TextEntry::make('project.name')->label('Proyek')->placeholder('-'),
                                TextEntry::make('delivery_location')->label('Lokasi Tujuan')->placeholder('-'),
                                TextEntry::make('recipient_name')->label('Penerima')->placeholder('-'),
                            ]),
                        Section::make('Barang dalam DO')
                            ->schema([
                                RepeatableEntry::make('consumableItems')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode Item'),
                                        TextEntry::make('item.name')->label('Barang'),
                                        TextEntry::make('qty_dispatched')->label('Qty Dikirim'),
                                        TextEntry::make('qty_returned')->label('Qty Kembali'),
                                    ]),
                            ]),
                    ]),
                Action::make('print_pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn ($record) => route('pdf.delivery-order-out', $record))
                    ->openUrlInNewTab(),
            ])
            ->headerActions([
                Action::make('view_all')
                    ->label('Buka Daftar DO')
                    ->url(DeliveryOrderOutResource::getUrl('index'))
                    ->color('gray'),
            ])
            ->paginated(false)
            ->emptyStateHeading('Tidak ada DO menunggu pengembalian')
            ->emptyStateDescription('Tidak ada Tools/Machinery yang masih tercatat di proyek.');
    }
}
