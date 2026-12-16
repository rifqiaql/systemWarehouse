<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama PT / Klien')
                    ->placeholder('Contoh: PT Waskita Adhi Sejahtera')
                    ->required()
                    ->maxLength(255),
                TextInput::make('contact_person')
                    ->label('Contact Person')
                    ->placeholder('Contoh: Budi Santoso')
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Telepon')
                    ->placeholder('Contoh: 0812-3456-7890')
                    ->tel()
                    ->maxLength(255),
                Textarea::make('address')
                    ->label('Alamat')
                    ->placeholder('Contoh: Jl. Raya Industri No. 10, Surabaya')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
