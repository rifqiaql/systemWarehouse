<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_order_returns', function (Blueprint $table): void {
            $table->unsignedInteger('return_sequence')->nullable();
        });

        DB::statement(<<<'SQL'
            UPDATE delivery_order_returns AS returns
            SET return_sequence = ordered.sequence_number
            FROM (
                SELECT id, ROW_NUMBER() OVER (
                    PARTITION BY do_out_id
                    ORDER BY return_date ASC, created_at ASC, id ASC
                ) AS sequence_number
                FROM delivery_order_returns
            ) AS ordered
            WHERE ordered.id = returns.id
        SQL);

        Schema::table('delivery_order_returns', function (Blueprint $table): void {
            $table->unique(['do_out_id', 'return_sequence'], 'delivery_order_returns_do_out_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_order_returns', function (Blueprint $table): void {
            $table->dropUnique('delivery_order_returns_do_out_sequence_unique');
            $table->dropColumn('return_sequence');
        });
    }
};
