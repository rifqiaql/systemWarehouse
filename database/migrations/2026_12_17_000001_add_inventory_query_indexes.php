<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumable_stocks', function (Blueprint $table): void {
            $table->index(['warehouse_id', 'condition', 'item_id'], 'stocks_warehouse_condition_item_idx');
        });

        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->index(['source_warehouse_id', 'status', 'do_date'], 'do_out_warehouse_status_date_idx');
        });

        Schema::table('do_out_consumable_items', function (Blueprint $table): void {
            $table->index(['do_out_id', 'item_id'], 'do_out_items_order_item_idx');
        });

        Schema::table('goods_receipts', function (Blueprint $table): void {
            $table->index(['warehouse_id', 'received_at'], 'goods_receipts_warehouse_date_idx');
        });

        Schema::table('warehouse_transfers', function (Blueprint $table): void {
            $table->index(['source_warehouse_id', 'transfer_date'], 'transfer_source_date_idx');
            $table->index(['destination_warehouse_id', 'transfer_date'], 'transfer_destination_date_idx');
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->index(['movement_type', 'effective_date'], 'movements_type_effective_date_idx');
            $table->index(['warehouse_id', 'movement_type', 'effective_date'], 'movements_warehouse_type_date_idx');
            $table->index('created_at', 'movements_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->dropIndex('movements_type_effective_date_idx');
            $table->dropIndex('movements_warehouse_type_date_idx');
            $table->dropIndex('movements_created_at_idx');
        });

        Schema::table('warehouse_transfers', function (Blueprint $table): void {
            $table->dropIndex('transfer_source_date_idx');
            $table->dropIndex('transfer_destination_date_idx');
        });

        Schema::table('goods_receipts', fn (Blueprint $table) => $table->dropIndex('goods_receipts_warehouse_date_idx'));
        Schema::table('do_out_consumable_items', fn (Blueprint $table) => $table->dropIndex('do_out_items_order_item_idx'));
        Schema::table('delivery_orders_out', fn (Blueprint $table) => $table->dropIndex('do_out_warehouse_status_date_idx'));
        Schema::table('consumable_stocks', fn (Blueprint $table) => $table->dropIndex('stocks_warehouse_condition_item_idx'));
    }
};
