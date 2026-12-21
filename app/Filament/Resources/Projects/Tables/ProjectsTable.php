<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Services\ExportImportService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('client'))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('project_code')
                    ->label('Kode Proyek')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Proyek')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client.name')
                    ->label('Klien / PT')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->toggleable(),
                TextColumn::make('year')
                    ->label('Tahun')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'completed' => 'info',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ]),
                SelectFilter::make('client_id')
                    ->label('Klien')
                    ->relationship('client', 'name'),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->infolist([
                        Section::make('Informasi Proyek')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('project_code')->label('Kode Proyek'),
                                TextEntry::make('name')->label('Nama Proyek'),
                                TextEntry::make('client.name')->label('Klien')->placeholder('-'),
                                TextEntry::make('location')->label('Lokasi')->placeholder('-'),
                                TextEntry::make('year')->label('Tahun'),
                                TextEntry::make('status')->label('Status')->badge(),
                            ]),
                    ]),
                Action::make('export_usage')
                    ->label('Laporan Excel (.xlsx)')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('success')
                    ->tooltip('Unduh rekap barang yang dikirim ke proyek dalam format Excel.')
                    ->action(fn ($record) => ExportImportService::exportProjectUsage($record)),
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
