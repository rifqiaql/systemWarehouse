<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Models\Client;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('name')
                    ->label('Nama PT / Klien')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact_person')
                    ->label('Contact Person')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Telepon'),
                TextColumn::make('projects_count')
                    ->label('Jumlah Proyek')
                    ->counts('projects')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->infolist([
                        Section::make('Informasi Klien')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('name')->label('Nama PT / Klien'),
                                TextEntry::make('contact_person')->label('Contact Person')->placeholder('-'),
                                TextEntry::make('phone')->label('Telepon')->placeholder('-'),
                                TextEntry::make('address')->label('Alamat')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Proyek yang Dikerjakan')
                            ->description('Proyek aktif dan proyek yang sudah selesai untuk klien ini.')
                            ->schema([
                                RepeatableEntry::make('activeProjects')
                                    ->label('Sedang dikerjakan')
                                    ->state(fn (Client $record) => $record->projects->where('status', 'active')->sortByDesc('year')->values())
                                    ->placeholder('Tidak ada proyek yang sedang berjalan.')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('project_code')->label('Kode Proyek'),
                                        TextEntry::make('name')->label('Nama Proyek'),
                                        TextEntry::make('location')->label('Lokasi')->placeholder('-'),
                                        TextEntry::make('year')->label('Tahun'),
                                    ]),
                                RepeatableEntry::make('completedProjects')
                                    ->label('Sudah dikerjakan')
                                    ->state(fn (Client $record) => $record->projects->where('status', 'completed')->sortByDesc('year')->values())
                                    ->placeholder('Belum ada proyek yang selesai.')
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('project_code')->label('Kode Proyek'),
                                        TextEntry::make('name')->label('Nama Proyek'),
                                        TextEntry::make('location')->label('Lokasi')->placeholder('-'),
                                        TextEntry::make('year')->label('Tahun'),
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
}
