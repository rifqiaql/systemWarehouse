<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some existing PostgreSQL installations have this column marked
        // NOT NULL despite the original migration declaring it nullable.
        // Canceled DOs must be able to release their sequence value.
        Schema::table('delivery_orders_out', function (Blueprint $table): void {
            $table->unsignedInteger('project_sequence')->nullable()->change();
        });

        DB::transaction(function (): void {
            // Keep canceled DOs in the database and in movement history, but
            // free their sequence number so active DOs can be numbered tightly.
            DB::table('delivery_orders_out')
                ->whereNotNull('project_sequence')
                ->update(['project_sequence' => null]);

            $projectIds = DB::table('delivery_orders_out')
                ->where('status', '!=', 'cancelled')
                ->distinct()
                ->orderBy('project_id')
                ->pluck('project_id');

            foreach ($projectIds as $projectId) {
                $orderIds = DB::table('delivery_orders_out')
                    ->where('project_id', $projectId)
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('do_date')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->pluck('id');

                foreach ($orderIds as $index => $orderId) {
                    DB::table('delivery_orders_out')
                        ->where('id', $orderId)
                        ->update(['project_sequence' => $index + 1]);
                }
            }
        });
    }

    public function down(): void
    {
        // Sequence values are presentation/order metadata. Restoring canceled
        // gaps cannot be done safely without preserving a separate snapshot.
    }
};
