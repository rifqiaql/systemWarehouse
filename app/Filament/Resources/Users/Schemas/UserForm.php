<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama')
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label('Email login')
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            Select::make('role')
                ->label('Role')
                ->options([
                    'admin' => 'Administrator',
                    'procurement' => 'Procurement',
                    'gudang' => 'Gudang',
                ])
                ->disabled(fn (?User $record): bool => $record !== null
                    && $record->getKey() === auth()->id()
                    && User::query()->where('role', 'admin')->count() <= 1)
                ->required(),
            TextInput::make('password')
                ->label('Password')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->minLength(12)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan jika password tidak ingin diubah.' : null),
        ]);
    }
}
