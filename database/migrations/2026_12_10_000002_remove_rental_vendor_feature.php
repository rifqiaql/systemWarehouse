<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rental_vendor_id');
        });

        Schema::dropIfExists('rental_vendors');
    }

    public function down(): void
    {
        Schema::create('rental_vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::table('tool_assets', function (Blueprint $table) {
            $table->foreignId('rental_vendor_id')->nullable()->constrained('rental_vendors')->nullOnDelete();
        });
    }
};
