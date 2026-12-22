<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->foreignId('source_warehouse_id')->nullable()->change();
        });

        Schema::table('do_out_consumable_items', function (Blueprint $table): void {
            $table->foreignId('warehouse_id')->nullable()->after('item_id')->constrained('warehouses')->restrictOnDelete();
        });

        DB::statement(<<<'SQL'
            UPDATE do_out_consumable_items
            SET warehouse_id = delivery_orders_out.source_warehouse_id
            FROM delivery_orders_out
            WHERE delivery_orders_out.id = do_out_consumable_items.do_out_id
              AND do_out_consumable_items.warehouse_id IS NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            UPDATE delivery_orders_out
            SET source_warehouse_id = do_out_consumable_items.warehouse_id
            FROM do_out_consumable_items
            WHERE do_out_consumable_items.do_out_id = delivery_orders_out.id
              AND delivery_orders_out.source_warehouse_id IS NULL
        SQL);

        Schema::table('do_out_consumable_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('warehouse_id');
        });

        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->foreignId('source_warehouse_id')->nullable(false)->change();
        });
    }
};
