<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ConsumableStock;
use App\Models\Item;
use App\Models\Project;
use App\Models\ToolAsset;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Users (3 roles) ──
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@warehouse.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Ketua Gudang',
            'email' => 'ketua@warehouse.test',
            'password' => bcrypt('password'),
            'role' => 'ketua',
        ]);

        User::create([
            'name' => 'Staff Procurement',
            'email' => 'procurement@warehouse.test',
            'password' => bcrypt('password'),
            'role' => 'procurement',
        ]);

        // ── Warehouses ──
        $gudangUtama = Warehouse::create([
            'code' => 'WH-001',
            'name' => 'Gudang Utama Jakarta',
            'type' => 'main',
            'address' => 'Jl. Raya Industri No. 10, Jakarta Timur',
        ]);

        $gudangUtama2 = Warehouse::create([
            'code' => 'WH-002',
            'name' => 'Gudang Utama Surabaya',
            'type' => 'main',
            'address' => 'Jl. Rungkut Industri No. 5, Surabaya',
        ]);

        $tempWarehouse = Warehouse::create([
            'code' => 'TMP-001',
            'name' => 'Temporary Warehouse - Pembelian Lapangan',
            'type' => 'temporary',
            'address' => 'Jl. Penyimpanan Sementara No. 3, Jakarta',
        ]);

        // ── Clients ──
        $client1 = Client::create([
            'name' => 'PT. Baja Konstruksi Indonesia',
            'contact_person' => 'Budi Santoso',
            'phone' => '021-55512345',
            'address' => 'Jl. Gatot Subroto No. 100, Jakarta Selatan',
        ]);

        $client2 = Client::create([
            'name' => 'PT. Mega Proyek Mandiri',
            'contact_person' => 'Andi Wijaya',
            'phone' => '031-87654321',
            'address' => 'Jl. HR. Muhammad No. 55, Surabaya',
        ]);

        // ── Projects ──
        Project::create([
            'client_id' => $client1->id,
            'project_code' => 'PRJ-2024-001',
            'name' => 'Pembangunan Gedung Office Tower A',
            'location' => 'BSD City, Tangerang Selatan',
            'year' => 2024,
            'status' => 'active',
        ]);

        Project::create([
            'client_id' => $client2->id,
            'project_code' => 'PRJ-2024-002',
            'name' => 'Renovasi Pabrik Unit B',
            'location' => 'SIER, Surabaya',
            'year' => 2024,
            'status' => 'active',
        ]);

        Project::create([
            'client_id' => $client1->id,
            'project_code' => 'PRJ-2023-005',
            'name' => 'Pemasangan Struktur Baja Gudang C',
            'location' => 'Cikarang, Bekasi',
            'year' => 2023,
            'status' => 'completed',
        ]);

        // ── Items (Consumables) ──
        $consumables = [
            [
                'item_code' => 'CON-001',
                'name' => 'Elektroda Las RB-26 (2.6mm)',
                'type' => 'consumable',
                'unit' => 'Box',
                'minimum_stock' => 20,
                'description' => 'Elektroda las mild steel, isi 5 kg/box',
            ],
            [
                'item_code' => 'CON-002',
                'name' => 'Batu Gerinda Potong 4"',
                'type' => 'consumable',
                'unit' => 'Pcs',
                'minimum_stock' => 50,
                'description' => 'Batu gerinda potong untuk grinder 4 inch',
            ],
            [
                'item_code' => 'CON-003',
                'name' => 'Sarung Tangan Las Kulit',
                'type' => 'consumable',
                'unit' => 'Pasang',
                'minimum_stock' => 10,
                'description' => 'Sarung tangan untuk safety pengelasan',
            ],
            [
                'item_code' => 'CON-004',
                'name' => 'Baut Mur M16x50 Grade 8.8',
                'type' => 'consumable',
                'unit' => 'Pcs',
                'minimum_stock' => 100,
                'description' => 'Baut mur high tensile untuk sambungan baja',
            ],
            [
                'item_code' => 'CON-005',
                'name' => 'Cat Anti Karat Primer',
                'type' => 'consumable',
                'unit' => 'Kaleng',
                'minimum_stock' => 5,
                'description' => 'Cat dasar anti karat untuk baja, 5 liter/kaleng',
            ],
        ];

        $consumableItems = [];
        foreach ($consumables as $c) {
            $consumableItems[] = Item::create($c);
        }

        // ── Items (Tools) ──
        $tools = [
            [
                'item_code' => 'TL-001',
                'name' => 'Mesin Las Inverter 200A',
                'type' => 'tool',
                'unit' => 'Unit',
                'minimum_stock' => 3,
                'description' => 'Mesin las listrik inverter 200 Ampere',
            ],
            [
                'item_code' => 'TL-002',
                'name' => 'Gerinda Tangan 4"',
                'type' => 'tool',
                'unit' => 'Unit',
                'minimum_stock' => 5,
                'description' => 'Angle grinder 4 inch',
            ],
            [
                'item_code' => 'TL-003',
                'name' => 'Bor Magnet',
                'type' => 'tool',
                'unit' => 'Unit',
                'minimum_stock' => 2,
                'description' => 'Magnetic drill untuk bor plat baja',
            ],
            [
                'item_code' => 'TL-004',
                'name' => 'Chain Block 3 Ton',
                'type' => 'tool',
                'unit' => 'Unit',
                'minimum_stock' => 2,
                'description' => 'Takel rantai manual kapasitas 3 ton',
            ],
        ];

        $toolItems = [];
        foreach ($tools as $t) {
            $toolItems[] = Item::create($t);
        }

        // ── Consumable Stocks ──
        // Gudang Utama Jakarta
        ConsumableStock::create(['item_id' => $consumableItems[0]->id, 'warehouse_id' => $gudangUtama->id, 'quantity' => 30]);
        ConsumableStock::create(['item_id' => $consumableItems[1]->id, 'warehouse_id' => $gudangUtama->id, 'quantity' => 60]);
        ConsumableStock::create(['item_id' => $consumableItems[2]->id, 'warehouse_id' => $gudangUtama->id, 'quantity' => 15]);
        ConsumableStock::create(['item_id' => $consumableItems[3]->id, 'warehouse_id' => $gudangUtama->id, 'quantity' => 200]);
        ConsumableStock::create(['item_id' => $consumableItems[4]->id, 'warehouse_id' => $gudangUtama->id, 'quantity' => 8]);

        // Gudang Utama Surabaya
        ConsumableStock::create(['item_id' => $consumableItems[0]->id, 'warehouse_id' => $gudangUtama2->id, 'quantity' => 10]);
        ConsumableStock::create(['item_id' => $consumableItems[1]->id, 'warehouse_id' => $gudangUtama2->id, 'quantity' => 25]);
        ConsumableStock::create(['item_id' => $consumableItems[3]->id, 'warehouse_id' => $gudangUtama2->id, 'quantity' => 50]);

        // Temporary Warehouse - stok kecil (baru dibeli)
        ConsumableStock::create(['item_id' => $consumableItems[2]->id, 'warehouse_id' => $tempWarehouse->id, 'quantity' => 5]);
        ConsumableStock::create(['item_id' => $consumableItems[4]->id, 'warehouse_id' => $tempWarehouse->id, 'quantity' => 3]);

        // ── Tool Assets ──
        // Mesin Las
        ToolAsset::create(['item_id' => $toolItems[0]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-WLD-001', 'serial_number' => 'WLD-SN-2024-001', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[0]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-WLD-002', 'serial_number' => 'WLD-SN-2024-002', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[0]->id, 'current_warehouse_id' => $gudangUtama2->id, 'asset_tag' => 'AST-WLD-003', 'serial_number' => 'WLD-SN-2024-003', 'ownership_type' => 'rented', 'rental_end_date' => '2025-06-30', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[0]->id, 'current_warehouse_id' => null, 'asset_tag' => 'AST-WLD-004', 'serial_number' => 'WLD-SN-2024-004', 'ownership_type' => 'owned', 'current_status' => 'in_use']);

        // Gerinda Tangan
        ToolAsset::create(['item_id' => $toolItems[1]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-GRD-001', 'serial_number' => 'GRD-SN-001', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[1]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-GRD-002', 'serial_number' => 'GRD-SN-002', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[1]->id, 'current_warehouse_id' => $gudangUtama2->id, 'asset_tag' => 'AST-GRD-003', 'serial_number' => 'GRD-SN-003', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[1]->id, 'current_warehouse_id' => null, 'asset_tag' => 'AST-GRD-004', 'serial_number' => 'GRD-SN-004', 'ownership_type' => 'owned', 'current_status' => 'in_use']);
        ToolAsset::create(['item_id' => $toolItems[1]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-GRD-005', 'serial_number' => 'GRD-SN-005', 'ownership_type' => 'owned', 'current_status' => 'maintenance', 'condition_note' => 'Switch rusak, perlu ganti']);

        // Bor Magnet
        ToolAsset::create(['item_id' => $toolItems[2]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-MAG-001', 'serial_number' => 'MAG-SN-001', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[2]->id, 'current_warehouse_id' => $gudangUtama2->id, 'asset_tag' => 'AST-MAG-002', 'serial_number' => 'MAG-SN-002', 'ownership_type' => 'rented', 'rental_end_date' => '2025-03-31', 'current_status' => 'available']);

        // Chain Block
        ToolAsset::create(['item_id' => $toolItems[3]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-CHN-001', 'serial_number' => 'CHN-SN-001', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[3]->id, 'current_warehouse_id' => $gudangUtama->id, 'asset_tag' => 'AST-CHN-002', 'serial_number' => 'CHN-SN-002', 'ownership_type' => 'owned', 'current_status' => 'available']);
        ToolAsset::create(['item_id' => $toolItems[3]->id, 'current_warehouse_id' => null, 'asset_tag' => 'AST-CHN-003', 'serial_number' => 'CHN-SN-003', 'ownership_type' => 'owned', 'current_status' => 'lost', 'condition_note' => 'Hilang di proyek Cikarang']);
    }
}
