<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use App\Services\AdjustConsumableStock;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConsumableStocksRelationManager extends RelationManager
{
    protected static string $relationship = 'consumableStocks';
    protected static ?string $title = 'Stok Material Habis Pakai';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('item_id')
                    ->label('Material (Consumable)')
                    ->relationship('item', 'name', fn ($query) => $query->where('type', 'consumable'))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabled(fn ($record) => $record !== null),
                TextInput::make('quantity')
                    ->label('Jumlah Stok')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('item.item_code')
                    ->label('Kode Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.name')
                    ->label('Nama Material')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.unit')
                    ->label('Satuan'),
                TextColumn::make('quantity')
                    ->label('Stok')
                    ->sortable()
                    ->badge()
                    ->color(fn ($record) => $record->quantity <= ($record->item?->minimum_stock ?? 0) ? 'danger' : 'success'),
                TextColumn::make('item.minimum_stock')
                    ->label('Stok Minimum'),
                TextColumn::make('updated_at')
                    ->label('Terakhir Update')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Action::make('adjustStock')
                    ->label('Penyesuaian Stok')
                    ->schema([
                        Select::make('item_id')
                            ->label('Material')
                            ->options(fn () => Item::query()->where('type', 'consumable')->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity_change')
                            ->label('Perubahan Jumlah')
                            ->numeric()
                            ->integer()
                            ->rule('not_in:0')
                            ->required()
                            ->helperText('Angka positif menambah stok; angka negatif mengurangi stok.'),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->required()
                            ->maxLength(2000)
                            ->placeholder('Contoh: Koreksi hasil stock opname.'),
                    ])
                    ->action(function (array $data): void {
                        app(AdjustConsumableStock::class)->handle(
                            (int) $this->getOwnerRecord()->getKey(),
                            (int) $data['item_id'],
                            (int) auth()->id(),
                            $data,
                        );
                    }),
            ])
            ->recordActions([
                Action::make('adjustStock')
                    ->label('Penyesuaian Stok')
                    ->schema([
                        TextInput::make('quantity_change')
                            ->label('Perubahan Jumlah')
                            ->numeric()
                            ->integer()
                            ->rule('not_in:0')
                            ->required()
                            ->helperText('Gunakan angka positif untuk menambah dan negatif untuk mengurangi.'),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->required()
                            ->maxLength(2000)
                            ->placeholder('Contoh: Koreksi hasil stock opname 14 Des 2026.'),
                    ])
                    ->action(function ($record, array $data): void {
                        app(AdjustConsumableStock::class)->handle(
                            (int) $record->warehouse_id,
                            (int) $record->item_id,
                            (int) auth()->id(),
                            $data,
                        );
                    }),
                ViewAction::make()
                    ->label('Riwayat Penyesuaian')
                    ->infolist([
                        RepeatableEntry::make('adjustments')
                            ->columns(4)
                            ->placeholder('Belum ada penyesuaian manual.')
                            ->schema([
                                TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                                TextEntry::make('user.name')->label('Petugas'),
                                TextEntry::make('quantity_change')->label('Perubahan')->badge(),
                                TextEntry::make('reason')->label('Alasan')->columnSpanFull(),
                                TextEntry::make('quantity_before')->label('Sebelum'),
                                TextEntry::make('quantity_after')->label('Sesudah'),
                            ]),
                    ]),
            ])
            ->defaultSort('item_id');
    }
}
