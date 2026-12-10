<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
                CreateAction::make()->label('Tambah Stok Manual'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah Stok'),
                DeleteAction::make(),
            ])
            ->defaultSort('item_id');
    }
}
