<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_order_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('do_out_id')->constrained('delivery_orders_out');
            $table->foreignId('destination_warehouse_id')->constrained('warehouses');
            $table->foreignId('receiver_user_id')->constrained('users');
            $table->string('sender_name');
            $table->date('return_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('do_return_tool_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('do_return_id')->constrained('delivery_order_returns')->cascadeOnDelete();
            $table->foreignId('tool_asset_id')->constrained('tool_assets');
            $table->string('return_condition'); // good, maintenance, lost
            $table->text('condition_note')->nullable();
            $table->timestamps();
        });

        Schema::create('do_return_consumable_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('do_return_id')->constrained('delivery_order_returns')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->integer('qty_returned');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('do_return_consumable_items');
        Schema::dropIfExists('do_return_tool_items');
        Schema::dropIfExists('delivery_order_returns');
    }
};
