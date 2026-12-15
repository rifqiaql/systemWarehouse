<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('items')->where('type', 'tool')->update(['type' => 'tools']);

        Schema::table('consumable_stocks', function (Blueprint $table): void {
            $table->dropUnique(['item_id', 'warehouse_id']);
            $table->string('storage_location')->default('');
            $table->string('condition')->default('good');
            $table->unique(['item_id', 'warehouse_id', 'storage_location', 'condition'], 'stock_item_warehouse_location_condition_unique');
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('storage_location')->default('');
            $table->string('condition')->default('good');
            $table->string('movement_type');
            $table->integer('quantity_change');
            $table->integer('quantity_after');
            $table->date('effective_date')->nullable();
            $table->nullableMorphs('reference');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'warehouse_id', 'created_at']);
        });

        Schema::table('do_out_consumable_items', function (Blueprint $table): void { $table->string('storage_location')->default(''); });
        Schema::table('do_return_consumable_items', function (Blueprint $table): void {
            $table->string('storage_location')->default('');
            $table->string('return_condition')->default('good');
        });
        Schema::table('goods_receipt_consumable_items', function (Blueprint $table): void {
            $table->string('storage_location')->default('');
            $table->string('condition')->default('good');
        });
        Schema::table('warehouse_transfer_consumables', function (Blueprint $table): void {
            $table->string('source_location')->default('');
            $table->string('destination_location')->default('');
        });

        DB::table('consumable_stocks')->orderBy('id')->chunk(500, function ($stocks): void {
            foreach ($stocks as $stock) {
                DB::table('inventory_movements')->insert([
                    'item_id' => $stock->item_id,
                    'warehouse_id' => $stock->warehouse_id,
                    'storage_location' => $stock->storage_location,
                    'condition' => $stock->condition,
                    'movement_type' => 'legacy_opening_balance',
                    'quantity_change' => $stock->quantity,
                    'quantity_after' => $stock->quantity,
                    'effective_date' => substr((string) $stock->created_at, 0, 10),
                    'notes' => 'Saldo saat generalisasi stok; histori sebelum tanggal ini tidak direkonstruksi.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::table('warehouse_transfer_consumables', fn (Blueprint $table) => $table->dropColumn(['source_location', 'destination_location']));
        Schema::table('goods_receipt_consumable_items', fn (Blueprint $table) => $table->dropColumn(['storage_location', 'condition']));
        Schema::table('do_return_consumable_items', fn (Blueprint $table) => $table->dropColumn(['storage_location', 'return_condition']));
        Schema::table('do_out_consumable_items', fn (Blueprint $table) => $table->dropColumn('storage_location'));
        Schema::table('consumable_stocks', function (Blueprint $table): void {
            $table->dropUnique('stock_item_warehouse_location_condition_unique');
            $table->dropColumn(['storage_location', 'condition']);
            $table->unique(['item_id', 'warehouse_id']);
        });
    }
};
