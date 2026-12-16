<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Models\Client;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('client_id')
                    ->label('Klien / PT')
                    ->placeholder('Pilih atau cari nama klien...')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->label('Nama PT')->placeholder('Contoh: PT Waskita Adhi Sejahtera')->required(),
                        TextInput::make('contact_person')->label('Contact Person')->placeholder('Contoh: Budi Santoso'),
                        TextInput::make('phone')->label('Telepon')->placeholder('Contoh: 0812-3456-7890'),
                    ]),
                TextInput::make('project_code')
                    ->label('Kode Proyek')
                    ->placeholder('Contoh: PRJ-2026-001')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('name')
                    ->label('Nama Proyek')
                    ->placeholder('Contoh: Renovasi Pabrik Unit B')
                    ->required()
                    ->maxLength(255),
                TextInput::make('location')
                    ->label('Lokasi')
                    ->placeholder('Contoh: Kawasan Industri Rungkut, Surabaya')
                    ->maxLength(255),
                TextInput::make('year')
                    ->label('Tahun')
                    ->numeric()
                    ->required()
                    ->default(date('Y'))
                    ->minValue(2000)
                    ->maxValue(2099),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->default('active')
                    ->required(),
            ]);
    }
}
