<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('closure_notes')->nullable();
        });

        Schema::table('do_out_consumable_items', function (Blueprint $table): void {
            $table->unsignedInteger('qty_consumed')->default(0);
            $table->unsignedInteger('qty_lost')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('do_out_consumable_items', function (Blueprint $table): void {
            $table->dropColumn(['qty_consumed', 'qty_lost']);
        });

        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('closed_by_user_id');
            $table->dropColumn(['closed_at', 'closure_notes']);
        });
    }
};
