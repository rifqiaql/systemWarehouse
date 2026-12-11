<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_asset_inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tool_asset_id')->constrained('tool_assets')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('inspector_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('inspection_date');
            $table->string('previous_status');
            $table->string('new_status');
            $table->text('previous_condition_note')->nullable();
            $table->text('findings');
            $table->timestamps();

            $table->index(['tool_asset_id', 'inspection_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_asset_inspections');
    }
};
