<?php

namespace App\Filament\Resources\Items\Tables;

use App\Services\ExportImportService;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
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

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'consumableStocks.warehouse',
                'toolAssets.currentWarehouse',
            ]))
            ->columns([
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
                        'consumable' => 'info',
                        'tool' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'consumable' => 'Consumable',
                        'tool' => 'Alat / Mesin',
                        default => $state,
                    }),
                TextColumn::make('unit')
                    ->label('Satuan'),
                TextColumn::make('total_stock')
                    ->label('Stok Tersedia')
                    ->badge()
                    ->getStateUsing(fn ($record) => $record->total_stock)
                    ->color(fn ($record): string => $record->total_stock < $record->minimum_stock ? 'danger' : 'success')
                    ->description(fn ($record) => $record->total_stock < $record->minimum_stock ? 'Di bawah batas minimum!' : null),
                TextColumn::make('asset_condition_summary')
                    ->label('Perlu Cek')
                    ->badge()
                    ->getStateUsing(fn (Item $record): string => self::assetConditionSummary($record))
                    ->color(fn (Item $record): string => self::assetConditionColor($record))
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
                        'tool' => 'Tool / Equipment',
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
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                            ->helperText('Format CSV: Kode Item, Nama Item, Tipe (Consumable/Tool), Satuan, Min Stok, Deskripsi')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $fullPath = storage_path('app/' . $data['csv_file']);
                        $count = ExportImportService::importItems($fullPath);
                        if (file_exists($fullPath)) {
                            @unlink($fullPath);
                        }
                        Notification::make()
                            ->title("Import Berhasil")
                            ->body("Sebanyak {$count} item berhasil diimpor / diperbarui.")
                            ->success()
                            ->send();
                    }),
            ])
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
                                        'tool' => 'Alat / Mesin',
                                        default => $state ?? '-',
                                    }),
                                TextEntry::make('unit')->label('Satuan'),
                                TextEntry::make('total_stock')->label('Stok Tersedia'),
                                TextEntry::make('minimum_stock')->label('Stok Minimum'),
                                TextEntry::make('description')->label('Deskripsi')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Sebaran Stok Consumable')
                            ->description('Jumlah pada setiap gudang. Lokasi dan jumlah ini berasal dari stok gudang.')
                            ->visible(fn (Item $record): bool => $record->type === 'consumable')
                            ->schema([
                                RepeatableEntry::make('consumableStocks')
                                    ->hiddenLabel()
                                    ->state(fn (Item $record) => $record->consumableStocks->where('quantity', '>', 0)->values())
                                    ->columns(2)
                                    ->placeholder('Belum ada stok consumable di gudang.')
                                    ->schema([
                                        TextEntry::make('warehouse.name')->label('Gudang'),
                                        TextEntry::make('quantity')->label('Jumlah'),
                                    ]),
                            ]),
                        Section::make('Sebaran Unit Alat & Mesin')
                            ->description('Setiap baris adalah satu unit fisik milik perusahaan.')
                            ->visible(fn (Item $record): bool => $record->type === 'tool')
                            ->schema([
                                RepeatableEntry::make('ownedToolAssets')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->placeholder('Belum ada unit alat atau mesin untuk item ini.')
                                    ->schema([
                                        TextEntry::make('asset_tag')->label('Asset Tag'),
                                        TextEntry::make('currentWarehouse.name')->label('Lokasi')->placeholder('Di site / luar gudang'),
                                        TextEntry::make('current_status')
                                            ->label('Status')
                                            ->badge()
                                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                                'available' => 'Tersedia',
                                                'in_use' => 'Di Site',
                                                'maintenance' => 'Maintenance',
                                                'scrapped' => 'Afkir',
                                                'lost' => 'Hilang',
                                                default => $state ?? '-',
                                            }),
                                        TextEntry::make('condition_note')->label('Catatan Kondisi')->placeholder('-'),
                                    ]),
                            ]),
                    ]),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function assetConditionSummary(Item $item): string
    {
        if ($item->type !== 'tool') {
            return '—';
        }

        $assets = $item->toolAssets->where('ownership_type', 'owned');
        $count = $assets->whereIn('current_status', ['maintenance', 'scrapped', 'lost'])->count();

        return $count > 0 ? "{$count} perlu cek" : '—';
    }

    private static function assetConditionColor(Item $item): string
    {
        if ($item->type !== 'tool') {
            return 'gray';
        }

        $assets = $item->toolAssets->where('ownership_type', 'owned');
        if ($assets->contains(fn ($asset): bool => in_array($asset->current_status, ['scrapped', 'lost'], true))) {
            return 'danger';
        }

        if ($assets->contains(fn ($asset): bool => $asset->current_status === 'maintenance')) {
            return 'warning';
        }

        return $assets->isEmpty() ? 'gray' : 'success';
    }
}
