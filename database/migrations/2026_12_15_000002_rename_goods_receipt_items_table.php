<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('goods_receipt_items')) {
            throw new \RuntimeException('The goods_receipt_items table already exists.');
        }

        if (! Schema::hasTable('goods_receipt_consumable_items')) {
            throw new \RuntimeException('The legacy goods_receipt_consumable_items table is missing.');
        }

        Schema::rename('goods_receipt_consumable_items', 'goods_receipt_items');
    }

    public function down(): void
    {
        if (! Schema::hasTable('goods_receipt_items') || Schema::hasTable('goods_receipt_consumable_items')) {
            throw new \RuntimeException('Cannot safely restore the legacy goods receipt item table name.');
        }

        Schema::rename('goods_receipt_items', 'goods_receipt_consumable_items');
    }
};
