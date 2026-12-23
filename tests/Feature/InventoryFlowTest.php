<?php

namespace Tests\Feature;

use App\Filament\Resources\WarehouseTransfers\Pages\CreateWarehouseTransfer;
use App\Models\Client;
use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\DoOutConsumableItem;
use App\Models\DoReturnConsumableItem;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AdjustConsumableStock;
use App\Services\CancelDeliveryOrderOut;
use App\Services\CloseDeliveryOrderOut;
use App\Services\ConfirmDeliveryOrderOutArrival;
use App\Services\DispatchDeliveryOrderOut;
use App\Services\ProcessDeliveryOrderReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_order_out_return_and_close_keep_stock_balanced(): void
    {
        [$user, $source, $destination, $item, $out, $line] = $this->makeDeliveryOrder(quantity: 6);

        app(DispatchDeliveryOrderOut::class)->handle($out);

        $this->assertSame('in_transit', $out->fresh()->status);
        app(ConfirmDeliveryOrderOutArrival::class)->handle(
            $out,
            now()->toDateString(),
            'Barang tiba untuk pengujian return.',
        );
        $this->assertSame('arrived', $out->fresh()->status);

        $this->assertStock($item, $source, '', 'good', 4);
        $this->assertSame(1, InventoryMovement::query()->where('movement_type', 'delivery_order_out')->count());

        $return = DeliveryOrderReturn::query()->create([
            'return_number' => 'DO-RET-TEST-001',
            'do_out_id' => $out->id,
            'destination_warehouse_id' => $destination->id,
            'receiver_user_id' => $user->id,
            'sender_name' => 'Teknik Test',
            'status' => 'in_transit',
            'tanggal_kirim_dari_site' => today()->toDateString(),
        ]);
        DoReturnConsumableItem::query()->create([
            'do_return_id' => $return->id,
            'do_out_consumable_item_id' => $line->id,
            'item_id' => $item->id,
            'qty_returned' => 2,
            'storage_location' => 'RAK B',
            'return_condition' => 'damaged',
        ]);

        app(ProcessDeliveryOrderReturn::class)->handle($return, today()->toDateString(), 'Diterima di workshop.');

        $this->assertSame(today()->toDateString(), $return->fresh()->tanggal_kirim_dari_site?->toDateString());

        $this->assertStock($item, $source, '', 'good', 4);
        $this->assertStock($item, $source, 'RAK B', 'damaged', 2);
        $this->assertStock($item, $destination, 'RAK B', 'damaged', 0);
        $this->assertSame('partially_returned', $out->fresh()->status);

        app(CloseDeliveryOrderOut::class)->handle($out, [
            $line->id => ['qty_consumed' => 3, 'qty_lost' => 1],
        ], $user->id, 'Sisa dipakai dan hilang dalam pengujian.');

        $this->assertSame('closed', $out->fresh()->status);
        $this->assertSame(3, $line->fresh()->qty_consumed);
        $this->assertSame(1, $line->fresh()->qty_lost);
        $this->assertStock($item, $source, '', 'good', 4);
        $this->assertStock($item, $source, 'RAK B', 'damaged', 2);
    }

    public function test_return_over_original_issued_quantity_rolls_back_stock_and_return_line(): void
    {
        [$user, $source, $destination, $item, $out, $line] = $this->makeDeliveryOrder(quantity: 5);
        $line->update(['qty_returned' => 3]);

        $return = DeliveryOrderReturn::query()->create([
            'return_number' => 'DO-RET-TEST-002',
            'do_out_id' => $out->id,
            'destination_warehouse_id' => $destination->id,
            'receiver_user_id' => $user->id,
            'sender_name' => 'Teknik Test',
            'status' => 'in_transit',
            'tanggal_kirim_dari_site' => today()->toDateString(),
        ]);
        DoReturnConsumableItem::query()->create([
            'do_return_id' => $return->id,
            'do_out_consumable_item_id' => $line->id,
            'item_id' => $item->id,
            'qty_returned' => 3,
            'storage_location' => '',
            'return_condition' => 'good',
        ]);

        try {
            app(ProcessDeliveryOrderReturn::class)->handle($return, today()->toDateString());
            $this->fail('Expected an over-return validation error.');
        } catch (ValidationException) {
            // The transaction must preserve the issued line and destination balance.
        }

        $this->assertSame(3, $line->fresh()->qty_returned);
        $this->assertStock($item, $destination, '', 'good', 0);
        $this->assertSame(0, InventoryMovement::query()->where('movement_type', 'delivery_order_return')->count());
    }

    public function test_cancelled_delivery_orders_do_not_leave_gaps_in_project_sequence(): void
    {
        [$user, $source, , $item, $first, $firstLine] = $this->makeDeliveryOrder(quantity: 1);
        $first->update(['project_sequence' => 1]);

        $cancelled = DeliveryOrderOut::query()->create([
            'do_number' => 'DO-OUT-TEST-CANCELLED',
            'source_warehouse_id' => $source->id,
            'project_id' => $first->project_id,
            'dispatcher_user_id' => $user->id,
            'recipient_name' => 'PIC Test',
            'do_date' => '2026-12-16',
            'status' => 'in_transit',
            'project_sequence' => 2,
        ]);
        $third = DeliveryOrderOut::query()->create([
            'do_number' => 'DO-OUT-TEST-THIRD',
            'source_warehouse_id' => $source->id,
            'project_id' => $first->project_id,
            'dispatcher_user_id' => $user->id,
            'recipient_name' => 'PIC Test',
            'do_date' => '2026-12-17',
            'status' => 'arrived',
            'project_sequence' => 3,
        ]);

        app(CancelDeliveryOrderOut::class)->handle($cancelled, 'DO dibatalkan untuk pengujian.', $user->id);

        $this->assertSame(1, $first->fresh()->project_sequence);
        $this->assertSame(2, $third->fresh()->project_sequence);
        $this->assertNull($cancelled->fresh()->project_sequence);
        $this->assertSame('cancelled', $cancelled->fresh()->status);

        $next = DeliveryOrderOut::query()->create([
            'do_number' => 'DO-OUT-TEST-NEXT',
            'source_warehouse_id' => $source->id,
            'project_id' => $first->project_id,
            'dispatcher_user_id' => $user->id,
            'recipient_name' => 'PIC Test',
            'do_date' => '2026-12-18',
            'status' => 'dispatched',
        ]);
        DoOutConsumableItem::query()->create([
            'do_out_id' => $next->id,
            'item_id' => $item->id,
            'storage_location' => '',
            'qty_dispatched' => 1,
            'qty_returned' => 0,
            'qty_consumed' => 0,
            'qty_lost' => 0,
        ]);

        app(DispatchDeliveryOrderOut::class)->handle($next);

        $this->assertSame(3, $next->fresh()->project_sequence);
        $this->assertSame(1, $firstLine->fresh()->qty_dispatched);
    }

    public function test_repaired_stock_moves_back_to_good_condition_with_auditable_movements(): void
    {
        [, , $warehouse, $item] = $this->makeInventory();
        $this->addStock($item, $warehouse, 'RAK 2', 'good', 4);

        $service = app(AdjustConsumableStock::class);
        $service->reclassify($warehouse->id, $item->id, 1, 'RAK 2', 'good', 'damaged', 2, 'Kerusakan saat inspeksi.');
        $service->reclassify($warehouse->id, $item->id, 1, 'RAK 2', 'damaged', 'good', 1, 'Satu unit selesai diperbaiki.');

        $this->assertStock($item, $warehouse, 'RAK 2', 'good', 3);
        $this->assertStock($item, $warehouse, 'RAK 2', 'damaged', 1);
        $this->assertSame(4, InventoryMovement::query()->where('movement_type', 'condition_change')->count());
    }

    public function test_non_admin_cannot_close_a_delivery_order(): void
    {
        [, , , , $out] = $this->makeDeliveryOrder(quantity: 2);
        $user = User::query()->create([
            'name' => 'Procurement Test',
            'email' => 'procurement-test@example.com',
            'password' => 'password',
            'role' => 'procurement',
        ]);
        $this->actingAs($user);

        $this->expectException(AuthorizationException::class);
        app(CloseDeliveryOrderOut::class)->handle($out, [], $user->id, 'Tes akses');
    }

    public function test_warehouse_transfer_moves_quantity_between_locations_and_records_both_legs(): void
    {
        [$user, $source, $destination, $item] = $this->makeInventory();
        $this->addStock($item, $source, 'RAK A', 'good', 5);

        Livewire::actingAs($user)
            ->test(CreateWarehouseTransfer::class)
            ->fillForm([
                'transfer_number' => 'TRF-TEST-001',
                'source_warehouse_id' => $source->id,
                'destination_warehouse_id' => $destination->id,
                'user_id' => $user->id,
                'transfer_date' => '2026-12-15',
                'consumableItems' => [[
                    'item_id' => $item->id,
                    'source_location' => 'RAK A',
                    'destination_location' => 'RAK B',
                    'quantity' => 2,
                ]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertStock($item, $source, 'RAK A', 'good', 3);
        $this->assertStock($item, $destination, 'RAK B', 'good', 2);
        $this->assertSame(1, InventoryMovement::query()->where('movement_type', 'warehouse_transfer_out')->count());
        $this->assertSame(1, InventoryMovement::query()->where('movement_type', 'warehouse_transfer_in')->count());
    }

    private function makeDeliveryOrder(int $quantity): array
    {
        [$user, $source, $destination, $item] = $this->makeInventory();
        $client = Client::query()->create(['name' => 'Client Test']);
        $project = Project::query()->create([
            'client_id' => $client->id,
            'project_code' => 'PRJ-TEST-001',
            'name' => 'Project Test',
            'year' => 2026,
            'status' => 'active',
        ]);
        $out = DeliveryOrderOut::query()->create([
            'do_number' => 'DO-OUT-TEST-001',
            'source_warehouse_id' => $source->id,
            'project_id' => $project->id,
            'dispatcher_user_id' => $user->id,
            'recipient_name' => 'PIC Test',
            'do_date' => '2026-12-15',
            'status' => 'dispatched',
        ]);
        $line = DoOutConsumableItem::query()->create([
            'do_out_id' => $out->id,
            'item_id' => $item->id,
            'storage_location' => '',
            'qty_dispatched' => $quantity,
            'qty_returned' => 0,
            'qty_consumed' => 0,
            'qty_lost' => 0,
        ]);
        $this->addStock($item, $source, '', 'good', 10);

        return [$user, $source, $destination, $item, $out, $line];
    }

    private function makeInventory(): array
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'inventory-test@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $this->actingAs($user);
        $source = Warehouse::query()->create(['code' => 'WH-T1', 'name' => 'Warehouse Test 1', 'type' => 'building']);
        $destination = Warehouse::query()->create(['code' => 'WH-T2', 'name' => 'Warehouse Test 2', 'type' => 'building']);
        $item = Item::query()->create([
            'item_code' => 'SP-TEST-001',
            'name' => 'Test Item',
            'type' => 'consumable',
            'unit' => 'pcs',
            'minimum_stock' => 0,
        ]);

        return [$user, $source, $destination, $item];
    }

    private function addStock(Item $item, Warehouse $warehouse, string $location, string $condition, int $quantity): void
    {
        ConsumableStock::query()->create([
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'storage_location' => $location,
            'condition' => $condition,
            'quantity' => $quantity,
        ]);
    }

    private function assertStock(Item $item, Warehouse $warehouse, string $location, string $condition, int $expected): void
    {
        $this->assertSame($expected, (int) (ConsumableStock::query()
            ->where('item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('storage_location', $location)
            ->where('condition', $condition)
            ->value('quantity') ?? 0));
    }
}
