<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ConsumableStock;
use App\Models\Item;
use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@systemwarehouse.test'],
            [
                'name' => 'Admin Dummy',
                'password' => Hash::make('WarehouseDemo123!'),
                'role' => 'admin',
            ],
        );
    }
}
