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
            $table->string('delivery_location')->nullable();
        });

        DB::statement(<<<'SQL'
            UPDATE delivery_orders_out AS delivery_orders
            SET delivery_location = projects.location
            FROM projects
            WHERE projects.id = delivery_orders.project_id
        SQL);
    }

    public function down(): void
    {
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->dropColumn('delivery_location');
        });
    }
};
