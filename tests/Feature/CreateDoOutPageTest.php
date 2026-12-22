<?php

namespace Tests\Feature;

use App\Filament\Resources\DeliveryOrderOuts\Pages\CreateDeliveryOrderOut;
use App\Models\Client;
use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\DoOutConsumableItem;
use App\Models\Item;
use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DispatchDeliveryOrderOut;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreateDoOutPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeFixtures(): array
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        $wh   = Warehouse::create(['code' => 'WH-A', 'name' => 'Gudang A', 'type' => 'building']);
        $item = Item::create(['item_code' => 'SP-001', 'name' => 'Test Item', 'type' => 'consumable', 'unit' => 'pcs', 'minimum_stock' => 0]);

        // One stock row — shared across tests in this class.
        $stock = ConsumableStock::create([
            'item_id'          => $item->id,
            'warehouse_id'     => $wh->id,
            'storage_location' => '',
            'condition'        => 'good',
            'quantity'         => 10,
        ]);

        $client  = Client::create(['name' => 'Client A']);
        $project = Project::create([
            'client_id'    => $client->id,
            'project_code' => 'PRJ-001',
            'name'         => 'Project A',
            'year'         => 2026,
            'status'       => 'active',
        ]);

        return [$user, $wh, $item, $project, $stock];
    }

    // ── Page load ──────────────────────────────────────────────────────────

    public function test_create_page_loads_without_error(): void
    {
        [$user] = $this->makeFixtures();

        Livewire::actingAs($user)
            ->test(CreateDeliveryOrderOut::class)
            ->assertStatus(200);
    }

    public function test_create_form_saves_and_dispatches_from_selected_warehouse(): void
    {
        [$user, $warehouse, $item, $project] = $this->makeFixtures();
        $secondWarehouse = Warehouse::create(['code' => 'WH-B', 'name' => 'Gudang B', 'type' => 'building']);
        ConsumableStock::create([
            'item_id' => $item->id,
            'warehouse_id' => $secondWarehouse->id,
            'storage_location' => '',
            'condition' => 'good',
            'quantity' => 5,
        ]);
        Livewire::actingAs($user)
            ->test(CreateDeliveryOrderOut::class)
            ->fillForm([
                'do_number' => 'DO-OUT-FORM-001',
                'project_id' => $project->id,
                'delivery_location' => 'Site Test',
                'do_date' => '2026-12-21',
                'recipient_name' => 'PIC Test',
                'dispatcher_user_id' => $user->id,
                'consumableItems' => [
                    [
                        'item_id' => $item->id,
                        'warehouse_id' => $warehouse->id,
                        'storage_location' => '',
                        'qty_dispatched' => 2,
                    ],
                    [
                        'item_id' => $item->id,
                        'warehouse_id' => $secondWarehouse->id,
                        'storage_location' => '',
                        'qty_dispatched' => 3,
                    ],
                ],
            ])
            ->assertFormSet([
                'consumableItems' => [
                    [
                        'item_id' => $item->id,
                        'warehouse_id' => $warehouse->id,
                        'storage_location' => '',
                        'qty_dispatched' => 2,
                    ],
                    [
                        'item_id' => $item->id,
                        'warehouse_id' => $secondWarehouse->id,
                        'storage_location' => '',
                        'qty_dispatched' => 3,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(\App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource::getUrl('index'));

        $this->assertDatabaseHas('delivery_orders_out', [
            'do_number' => 'DO-OUT-FORM-001',
            'project_id' => $project->id,
        ]);
        $this->assertDatabaseHas('consumable_stocks', [
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 8,
        ]);
        $this->assertDatabaseHas('consumable_stocks', [
            'item_id' => $item->id,
            'warehouse_id' => $secondWarehouse->id,
            'quantity' => 2,
        ]);
    }

    // ── Dispatch with per-line warehouse_id ────────────────────────────────

    public function test_dispatch_deducts_stock_from_line_warehouse(): void
    {
        [$user, $wh, $item, $project, $stock] = $this->makeFixtures();

        $out = DeliveryOrderOut::create([
            'do_number'          => 'DO-OUT-DIRECT-001',
            'project_id'         => $project->id,
            'delivery_location'  => 'Site Test',
            'do_date'            => '2026-12-21',
            'recipient_name'     => 'PIC Test',
            'dispatcher_user_id' => $user->id,
            'status'             => 'dispatched',
        ]);

        DoOutConsumableItem::create([
            'do_out_id'        => $out->id,
            'item_id'          => $item->id,
            'warehouse_id'     => $wh->id,
            'storage_location' => '',
            'qty_dispatched'   => 3,
        ]);

        app(DispatchDeliveryOrderOut::class)->handle($out);

        // Stock in source warehouse reduced by qty_dispatched.
        $this->assertDatabaseHas('consumable_stocks', [
            'item_id'          => $item->id,
            'warehouse_id'     => $wh->id,
            'storage_location' => '',
            'condition'        => 'good',
            'quantity'         => 7,
        ]);

        // Line retains warehouse_id.
        $this->assertDatabaseHas('do_out_consumable_items', [
            'do_out_id'    => $out->id,
            'item_id'      => $item->id,
            'warehouse_id' => $wh->id,
        ]);
    }

    // ── Missing warehouse_id on line is rejected ───────────────────────────

    public function test_dispatch_rejects_line_without_warehouse(): void
    {
        [$user, $wh, $item, $project] = $this->makeFixtures();

        $out = DeliveryOrderOut::create([
            'do_number'          => 'DO-NO-WH-001',
            'project_id'         => $project->id,
            'delivery_location'  => 'Site Test',
            'do_date'            => '2026-12-21',
            'recipient_name'     => 'PIC Test',
            'dispatcher_user_id' => $user->id,
            'status'             => 'dispatched',
            // source_warehouse_id intentionally NULL (new multi-wh mode)
        ]);

        DoOutConsumableItem::create([
            'do_out_id'        => $out->id,
            'item_id'          => $item->id,
            'warehouse_id'     => null,   // ← missing
            'storage_location' => '',
            'qty_dispatched'   => 1,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(DispatchDeliveryOrderOut::class)->handle($out);
    }
}
