<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            if (! Schema::hasColumn('delivery_orders_out', 'tanggal_tiba_di_site')) {
                $table->date('tanggal_tiba_di_site')->nullable();
            }

            if (! Schema::hasColumn('delivery_orders_out', 'site_arrival_notes')) {
                $table->text('site_arrival_notes')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['tanggal_tiba_di_site', 'site_arrival_notes'],
                fn (string $column): bool => Schema::hasColumn('delivery_orders_out', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
