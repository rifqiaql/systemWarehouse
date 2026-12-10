<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('do_return_tool_items', function (Blueprint $table) {
            $table->foreignId('do_out_tool_item_id')
                ->nullable()
                ->after('do_return_id')
                ->constrained('do_out_tool_items')
                ->restrictOnDelete();
        });

        Schema::table('do_return_consumable_items', function (Blueprint $table) {
            $table->foreignId('do_out_consumable_item_id')
                ->nullable()
                ->after('do_return_id')
                ->constrained('do_out_consumable_items')
                ->restrictOnDelete();
        });

        DB::table('do_return_tool_items')
            ->whereNull('do_out_tool_item_id')
            ->update([
                'do_out_tool_item_id' => DB::raw('(
                    SELECT MIN(issued.id)
                    FROM do_out_tool_items AS issued
                    INNER JOIN delivery_order_returns AS returns ON returns.id = do_return_tool_items.do_return_id
                    WHERE issued.do_out_id = returns.do_out_id
                      AND issued.tool_asset_id = do_return_tool_items.tool_asset_id
                )'),
            ]);

        DB::table('do_return_consumable_items')
            ->whereNull('do_out_consumable_item_id')
            ->update([
                'do_out_consumable_item_id' => DB::raw('(
                    SELECT MIN(issued.id)
                    FROM do_out_consumable_items AS issued
                    INNER JOIN delivery_order_returns AS returns ON returns.id = do_return_consumable_items.do_return_id
                    WHERE issued.do_out_id = returns.do_out_id
                      AND issued.item_id = do_return_consumable_items.item_id
                )'),
            ]);

    }

    public function down(): void
    {
        Schema::table('do_return_tool_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('do_out_tool_item_id');
        });

        Schema::table('do_return_consumable_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('do_out_consumable_item_id');
        });
    }
};
