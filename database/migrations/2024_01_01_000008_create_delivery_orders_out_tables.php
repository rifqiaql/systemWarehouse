<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_orders_out', function (Blueprint $table) {
            $table->id();
            $table->string('do_number')->unique();
            $table->foreignId('source_warehouse_id')->constrained('warehouses');
            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('dispatcher_user_id')->constrained('users');
            $table->string('recipient_name');
            $table->date('do_date');
            $table->string('status')->default('dispatched'); // dispatched, partially_returned, fully_returned
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('do_out_tool_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('do_out_id')->constrained('delivery_orders_out')->cascadeOnDelete();
            $table->foreignId('tool_asset_id')->constrained('tool_assets');
            $table->string('status')->default('on_site'); // on_site, returned, lost_damaged
            $table->timestamps();
        });

        Schema::create('do_out_consumable_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('do_out_id')->constrained('delivery_orders_out')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->integer('qty_dispatched');
            $table->integer('qty_returned')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('do_out_consumable_items');
        Schema::dropIfExists('do_out_tool_items');
        Schema::dropIfExists('delivery_orders_out');
    }
};
