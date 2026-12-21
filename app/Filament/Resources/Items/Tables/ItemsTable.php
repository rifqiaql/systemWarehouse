<?php

namespace App\Filament\Resources\Items\Tables;

use App\Services\ExportImportService;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withSum(['consumableStocks as dashboard_total_stock' => fn (Builder $stockQuery) => $stockQuery->where('condition', 'good')], 'quantity')
                ->withSum(['consumableStocks as dashboard_damaged_stock' => fn (Builder $stockQuery) => $stockQuery->where('condition', 'damaged')], 'quantity'))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('item_code')
                    ->label('Kode Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'consumable', 'sparepart' => 'info',
                        'tools', 'machinery' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consumable' => 'Consumable',
                        'tools' => 'Tools',
                        'machinery' => 'Machinery',
                        'sparepart' => 'Sparepart',
                        default => $state,
                    }),
                TextColumn::make('unit')
                    ->label('Satuan'),
                TextColumn::make('total_stock')
                    ->label('Stok Tersedia')
                    ->badge()
                    ->getStateUsing(fn (Item $record): int => (int) $record->dashboard_total_stock)
                    ->color(fn (Item $record): string => (int) $record->dashboard_total_stock < $record->minimum_stock ? 'danger' : 'success')
                    ->description(fn (Item $record) => (int) $record->dashboard_total_stock < $record->minimum_stock ? 'Di bawah batas minimum!' : null),
                TextColumn::make('damaged_stock_summary')
                    ->label('Indikasi Rusak')
                    ->badge()
                    ->getStateUsing(fn (Item $record): string => (int) $record->dashboard_damaged_stock > 0 ? ((int) $record->dashboard_damaged_stock . ' rusak') : '—')
                    ->color(fn (Item $record): string => (int) $record->dashboard_damaged_stock > 0 ? 'danger' : 'gray')
                    ->toggleable(),
                TextColumn::make('minimum_stock')
                    ->label('Min. Stok')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe Item')
                    ->options([
                        'consumable' => 'Consumable',
                        'tools' => 'Tools',
                        'machinery' => 'Machinery',
                        'sparepart' => 'Sparepart',
                    ]),
            ])
            ->headerActions([
                Action::make('export_excel')
                    ->label('Export Excel (.xlsx)')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->action(fn () => ExportImportService::exportItems()),
                Action::make('import_csv')
                    ->label('Import CSV')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('info')
                    ->schema([
                        FileUpload::make('csv_file')
                            ->label('Pilih File CSV')
                            ->disk('local')
                            ->directory('temp-imports')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                            ->helperText('Format CSV: Kode Item, Nama Item, Tipe (Tools/Machinery/Consumable/Sparepart), Satuan, Min Stok, Deskripsi')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $fullPath = Storage::disk('local')->path($data['csv_file']);
                        try {
                            $count = ExportImportService::importItems($fullPath);
                        } finally {
                            Storage::disk('local')->delete($data['csv_file']);
                        }
                        Notification::make()
                            ->title("Import Berhasil")
                            ->body("Sebanyak {$count} item berhasil diimpor / diperbarui.")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Lokasi & Kondisi')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Master Item')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('item_code')->label('Kode Item'),
                                TextEntry::make('name')->label('Nama Item'),
                                TextEntry::make('type')
                                    ->label('Tipe')
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'consumable' => 'Consumable',
                                        'tools' => 'Tools', 'machinery' => 'Machinery', 'sparepart' => 'Sparepart',
                                        default => $state ?? '-',
                                    }),
                                TextEntry::make('unit')->label('Satuan'),
                                TextEntry::make('total_stock')->label('Stok Tersedia'),
                                TextEntry::make('minimum_stock')->label('Stok Minimum'),
                                TextEntry::make('description')->label('Deskripsi')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Sebaran Stok per Gudang')
                            ->description('Jumlah per gudang, sublokasi, dan kondisi item.')
                            ->visible(fn (Item $record): bool => $record->consumableStocks()->exists())
                            ->schema([
                                RepeatableEntry::make('consumableStocks')
                                    ->hiddenLabel()
                                    ->state(fn (Item $record) => $record->consumableStocks()->with('warehouse')->where('quantity', '>', 0)->get())
                                    ->columns(2)
                                    ->placeholder('Belum ada stok item di gudang.')
                                    ->schema([
                                        TextEntry::make('warehouse.name')->label('Gudang'),
                                        TextEntry::make('storage_location')->label('Sublokasi')->placeholder('Lokasi umum'),
                                        TextEntry::make('condition')->label('Kondisi')->badge()->formatStateUsing(fn (?string $state) => $state === 'damaged' ? 'Rusak' : 'Baik'),
                                        TextEntry::make('quantity')->label('Jumlah'),
                                    ]),
                            ]),
                    ]),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Item $record): bool => ! $record->hasOperationalRecords()),
            ])
            ->toolbarActions([]);
    }
}
