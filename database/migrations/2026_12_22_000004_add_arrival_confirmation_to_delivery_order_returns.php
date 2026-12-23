<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('delivery_order_returns', 'status')) {
            // Existing return rows were already processed into stock.
            Schema::table('delivery_order_returns', function (Blueprint $table): void {
                $table->string('status')->default('received');
            });
        }

        if (! Schema::hasColumn('delivery_order_returns', 'site_arrival_notes')) {
            Schema::table('delivery_order_returns', function (Blueprint $table): void {
                $table->text('site_arrival_notes')->nullable();
            });
        }

        Schema::table('delivery_order_returns', function (Blueprint $table): void {
            $table->date('return_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_order_returns', function (Blueprint $table): void {
            if (Schema::hasColumn('delivery_order_returns', 'site_arrival_notes')) {
                $table->dropColumn('site_arrival_notes');
            }

            if (Schema::hasColumn('delivery_order_returns', 'status')) {
                $table->dropColumn('status');
            }
        });

        // Keep return_date nullable: some pending returns may have no arrival date.
    }
};
