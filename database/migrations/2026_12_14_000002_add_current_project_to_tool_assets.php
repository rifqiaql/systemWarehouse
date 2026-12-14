<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_assets', function (Blueprint $table): void {
            $table->foreignId('current_project_id')
                ->nullable()
                ->after('current_warehouse_id')
                ->constrained('projects')
                ->nullOnDelete();
        });

        $activeAssignments = DB::table('do_out_tool_items')
            ->join('delivery_orders_out', 'delivery_orders_out.id', '=', 'do_out_tool_items.do_out_id')
            ->where('do_out_tool_items.status', 'on_site')
            ->select(['do_out_tool_items.tool_asset_id', 'delivery_orders_out.project_id'])
            ->get();

        foreach ($activeAssignments as $assignment) {
            DB::table('tool_assets')
                ->where('id', $assignment->tool_asset_id)
                ->whereNull('current_project_id')
                ->update(['current_project_id' => $assignment->project_id]);
        }
    }

    public function down(): void
    {
        Schema::table('tool_assets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_project_id');
        });
    }
};
