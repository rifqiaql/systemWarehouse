<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('current_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('asset_tag')->unique();
            $table->string('serial_number')->nullable();
            $table->string('ownership_type')->default('owned'); // owned, rented
            $table->foreignId('rental_vendor_id')->nullable()->constrained('rental_vendors')->nullOnDelete();
            $table->date('rental_end_date')->nullable();
            $table->string('current_status')->default('available'); // available, in_use, maintenance, scrapped, lost
            $table->text('condition_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_assets');
    }
};
