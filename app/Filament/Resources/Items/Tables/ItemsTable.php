<?php

namespace App\Filament\Resources\Items\Tables;

use App\Services\ExportImportService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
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
                    ->label('Total Stok Tersedia')
                    ->badge()
                    ->getStateUsing(fn ($record) => $record->total_stock)
                    ->color(fn ($record): string => $record->total_stock < $record->minimum_stock ? 'danger' : 'success')
                    ->description(fn ($record) => $record->total_stock < $record->minimum_stock ? 'Di bawah batas minimum!' : null),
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
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
