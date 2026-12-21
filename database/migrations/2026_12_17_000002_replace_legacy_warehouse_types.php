<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Old values described warehouse function, not its physical construction.
        // Use Bangunan as the safe initial classification; admins can correct
        // container and semi-building warehouses through the warehouse editor.
        DB::table('warehouses')
            ->whereIn('type', ['main', 'temporary', 'site'])
            ->update(['type' => 'building', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('warehouses')->where('type', 'container')->update(['type' => 'temporary']);
        DB::table('warehouses')->where('type', 'semi_building')->update(['type' => 'site']);
        DB::table('warehouses')->where('type', 'building')->update(['type' => 'main']);
    }
};
