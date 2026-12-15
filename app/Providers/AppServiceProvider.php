<?php

namespace App\Providers;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keep the column chooser useful across every table: checked columns
        // should be individually hideable, and changes should apply at once.
        TextColumn::configureUsing(fn (TextColumn $column) => $column->toggleable());
        Table::configureUsing(fn (Table $table) => $table->deferColumnManager(false));
    }
}
