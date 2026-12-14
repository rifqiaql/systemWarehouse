<?php

namespace App\Filament\Resources\ToolAssets\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ToolAssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'currentWarehouse', 'currentProject']))
            ->columns([
                TextColumn::make('asset_tag')
                    ->label('Asset Tag')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('item.name')
                    ->label('Nama Alat / Mesin')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('serial_number')
                    ->label('Serial No.')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('currentWarehouse.name')
                    ->label('Gudang Saat Ini')
                    ->default('Di Luar / Site Proyek')
                    ->sortable(),
                TextColumn::make('currentProject.name')
                    ->label('Proyek Aktif')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('current_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'in_use' => 'info',
                        'maintenance' => 'warning',
                        'scrapped' => 'danger',
                        'lost' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'Available',
                        'in_use' => 'In Use',
                        'maintenance' => 'Maintenance',
                        'scrapped' => 'Scrapped',
                        'lost' => 'Lost',
                        default => $state,
                    }),
                TextColumn::make('condition_note')
                    ->label('Catatan')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('current_status')
                    ->label('Status')
                    ->options([
                        'available' => 'Available',
                        'in_use' => 'In Use',
                        'maintenance' => 'Maintenance',
                        'scrapped' => 'Scrapped',
                        'lost' => 'Lost',
                    ]),
                SelectFilter::make('current_warehouse_id')
                    ->label('Gudang')
                    ->relationship('currentWarehouse', 'name'),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail / Riwayat')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Identitas Unit')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('asset_tag')->label('Asset Tag'),
                                TextEntry::make('item.name')->label('Nama Alat / Mesin'),
                                TextEntry::make('serial_number')->label('Nomor Seri')->placeholder('-'),
                                TextEntry::make('currentWarehouse.name')->label('Lokasi Gudang')->placeholder('Di luar gudang / site'),
                                TextEntry::make('currentProject.name')->label('Proyek Aktif')->placeholder('—'),
                                TextEntry::make('current_status')->label('Status')->badge(),
                                TextEntry::make('condition_note')->label('Catatan Kondisi')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Riwayat Pemeriksaan Gudang')
                            ->schema([
                                RepeatableEntry::make('inspections')
                                    ->hiddenLabel()
                                    ->columns(5)
                                    ->schema([
                                        TextEntry::make('inspection_date')->label('Tanggal')->date('d M Y'),
                                        TextEntry::make('inspector.name')->label('Diperiksa Oleh')->placeholder('-'),
                                        TextEntry::make('warehouse.name')->label('Gudang'),
                                        TextEntry::make('previous_status')->label('Status Sebelumnya')->badge(),
                                        TextEntry::make('new_status')->label('Status Hasil')->badge(),
                                        TextEntry::make('previous_condition_note')->label('Catatan Sebelumnya')->placeholder('-'),
                                        TextEntry::make('findings')->label('Temuan & Tindakan')->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
                Action::make('inspect')
                    ->label('Catat Pemeriksaan')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('warning')
                    ->modalHeading('Pemeriksaan Unit di Gudang')
                    ->modalSubmitActionLabel('Simpan Pemeriksaan')
                    ->schema([
                        DatePicker::make('inspection_date')
                            ->label('Tanggal Pemeriksaan')
                            ->default(now())
                            ->required(),
                        Select::make('new_status')
                            ->label('Status Setelah Pemeriksaan')
                            ->options([
                                'available' => 'Baik / Siap Digunakan',
                                'maintenance' => 'Rusak / Perlu Maintenance',
                                'scrapped' => 'Afkir / Tidak Layak Digunakan',
                            ])
                            ->default(fn ($record) => $record->current_status)
                            ->required(),
                        Textarea::make('findings')
                            ->label('Temuan & Tindakan')
                            ->placeholder('Contoh: kabel terkelupas, unit dipindahkan ke maintenance.')
                            ->rows(3)
                            ->required()
                            ->maxLength(5000),
                    ])
                    ->action(function ($record, array $data): void {
                        app(\App\Services\RecordToolAssetInspection::class)->handle(
                            $record,
                            (int) auth()->id(),
                            $data,
                        );

                        Notification::make()
                            ->title('Pemeriksaan tersimpan')
                            ->success()
                            ->send();
                    })
                    ->visible(fn ($record): bool => (bool) $record->current_warehouse_id
                        && in_array($record->current_status, ['available', 'maintenance'], true)),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
