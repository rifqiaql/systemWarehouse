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
            $table->unsignedInteger('project_sequence')->nullable();
        });

        DB::statement(<<<'SQL'
            UPDATE delivery_orders_out AS delivery_orders
            SET project_sequence = ordered.sequence_number
            FROM (
                SELECT id, ROW_NUMBER() OVER (
                    PARTITION BY project_id
                    ORDER BY do_date ASC, created_at ASC, id ASC
                ) AS sequence_number
                FROM delivery_orders_out
            ) AS ordered
            WHERE ordered.id = delivery_orders.id
        SQL);

        DB::statement('ALTER TABLE delivery_orders_out ALTER COLUMN project_sequence SET NOT NULL');

        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->unique(['project_id', 'project_sequence'], 'delivery_orders_out_project_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->dropUnique('delivery_orders_out_project_sequence_unique');
            $table->dropColumn('project_sequence');
        });
    }
};
