<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->label('Email login')->searchable()->sortable(),
                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin' => 'Administrator',
                        'procurement' => 'Procurement',
                        'gudang' => 'Gudang',
                        'ketua' => 'Ketua',
                        default => str($state)->headline()->toString(),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'danger',
                        'procurement' => 'warning',
                        'gudang' => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->visible(fn (User $record): bool => auth()->id() !== $record->getKey()
                        && (! $record->isAdmin() || User::query()->where('role', 'admin')->count() > 1)),
            ])
            ->toolbarActions([]);
    }
}
