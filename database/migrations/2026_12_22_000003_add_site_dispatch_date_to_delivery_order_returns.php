<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('delivery_order_returns', 'tanggal_kirim_dari_site')) {
            Schema::table('delivery_order_returns', function (Blueprint $table): void {
                $table->date('tanggal_kirim_dari_site')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('delivery_order_returns', 'tanggal_kirim_dari_site')) {
            Schema::table('delivery_order_returns', function (Blueprint $table): void {
                $table->dropColumn('tanggal_kirim_dari_site');
            });
        }
    }
};
