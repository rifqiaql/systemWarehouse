<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number')->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('received_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('received_at');
            $table->string('supplier_name')->nullable();
            $table->string('supplier_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('goods_receipt_consumable_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->unsignedInteger('qty_received');
            $table->timestamps();

            $table->index(['goods_receipt_id', 'item_id']);
        });

        Schema::create('goods_receipt_tool_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('tool_asset_id')->unique()->constrained('tool_assets')->restrictOnDelete();
            $table->timestamps();

            $table->index(['goods_receipt_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_tool_items');
        Schema::dropIfExists('goods_receipt_consumable_items');
        Schema::dropIfExists('goods_receipts');
    }
};
