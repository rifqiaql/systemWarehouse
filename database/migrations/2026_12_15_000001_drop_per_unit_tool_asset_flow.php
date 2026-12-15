<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    private array $legacyTables = [
        'tool_asset_inspections',
        'do_return_tool_items',
        'do_out_tool_items',
        'goods_receipt_tool_items',
        'warehouse_transfer_tools',
        'tool_assets',
    ];

    public function up(): void
    {
        $nonEmpty = [];

        foreach ($this->legacyTables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                $nonEmpty[] = $table;
            }
        }

        if ($nonEmpty !== []) {
            throw new RuntimeException(
                'Legacy per-unit asset tables contain data and were not dropped: ' . implode(', ', $nonEmpty)
            );
        }

        foreach ($this->legacyTables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This migration permanently removes the deprecated per-unit asset schema. Restore it from a database backup if needed.'
        );
    }
};
