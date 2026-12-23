<?php

namespace Tests\Feature;

use App\Filament\Resources\DeliveryOrderOuts\Pages\CreateDeliveryOrderOut;
use App\Filament\Resources\DeliveryOrderReturns\Pages\ListDeliveryOrderReturns;
use App\Filament\Resources\DeliveryOrderReturns\Pages\CreateDeliveryOrderReturn;
use App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource;
use App\Models\Client;
use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\DoOutConsumableItem;
use App\Models\DoReturnConsumableItem;
use App\Models\Item;
use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DispatchDeliveryOrderOut;
use App\Services\ConfirmDeliveryOrderOutArrival;
use App\Services\ProcessDeliveryOrderReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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

    public function test_return_list_can_show_legacy_data_before_arrival_migrations(): void
    {
        [$user] = $this->makeFixtures();

        Schema::table('delivery_order_returns', function (Blueprint $table): void {
            $table->dropColumn(['status', 'tanggal_kirim_dari_site', 'site_arrival_notes']);
        });

        $this->assertFalse(DeliveryOrderReturnResource::canCreate());

        Livewire::actingAs($user)
            ->test(ListDeliveryOrderReturns::class)
            ->assertStatus(200);
    }

    public function test_return_list_loads_with_arrival_workflow(): void
    {
        [$user] = $this->makeFixtures();

        Livewire::actingAs($user)
            ->test(ListDeliveryOrderReturns::class)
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
            'status' => 'in_transit',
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

        $doOut = DeliveryOrderOut::query()->where('do_number', 'DO-OUT-FORM-001')->firstOrFail();
        $arrivalDate = today()->toDateString();
        app(ConfirmDeliveryOrderOutArrival::class)->handle($doOut, $arrivalDate, 'Diterima oleh PIC site.');

        $doOut->refresh();
        $this->assertSame('arrived', $doOut->status);
        $this->assertSame($arrivalDate, $doOut->tanggal_tiba_di_site?->toDateString());
        $this->assertSame('Diterima oleh PIC site.', $doOut->site_arrival_notes);

        $outLine = $doOut->consumableItems()->where('warehouse_id', $warehouse->id)->firstOrFail();
        $secondLine = $doOut->consumableItems()->where('warehouse_id', $secondWarehouse->id)->firstOrFail();
        Livewire::actingAs($user)
            ->test(CreateDeliveryOrderReturn::class)
            ->fillForm([
                'return_number' => 'DO-RET-FORM-001',
                'do_out_id' => $doOut->id,
                'tanggal_kirim_dari_site' => today()->toDateString(),
                'sender_name' => 'PIC Test',
                'receiver_user_id' => $user->id,
                'consumableItems' => [
                    ['do_out_consumable_item_id' => $outLine->id, 'storage_location' => '', 'return_condition' => 'good', 'qty_returned' => 1],
                    ['do_out_consumable_item_id' => $secondLine->id, 'storage_location' => '', 'return_condition' => 'good', 'qty_returned' => 1],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $deliveryReturn = DeliveryOrderReturn::query()->where('return_number', 'DO-RET-FORM-001')->firstOrFail();
        $this->assertSame('Gudang A, Gudang B', $deliveryReturn->receivingWarehousesLabel());
        $this->assertSame(8, (int) ConsumableStock::query()
            ->where('item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->value('quantity'));
        $this->assertSame(0, (int) $outLine->fresh()->qty_returned);

        app(ProcessDeliveryOrderReturn::class)->handle($deliveryReturn, today()->toDateString(), 'Diterima kembali di workshop.');

        $this->assertSame('received', $deliveryReturn->fresh()->status);
        $this->assertSame(today()->toDateString(), $deliveryReturn->fresh()->return_date?->toDateString());

        $this->assertDatabaseHas('delivery_orders_out', [
            'id' => $doOut->id,
            'status' => 'partially_returned',
        ]);
        $this->assertDatabaseHas('consumable_stocks', [
            'item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 9,
        ]);
        $this->assertDatabaseHas('consumable_stocks', [
            'item_id' => $item->id,
            'warehouse_id' => $secondWarehouse->id,
            'quantity' => 3,
        ]);

        try {
            app(ProcessDeliveryOrderReturn::class)->handle($deliveryReturn->fresh(), today()->toDateString());
            $this->fail('Expected repeated workshop arrival confirmation to be rejected.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame(1, (int) $outLine->fresh()->qty_returned);
        }
    }

    public function test_arrival_confirmation_cannot_be_repeated(): void
    {
        [$user, $warehouse, $item, $project] = $this->makeFixtures();
        $doOut = DeliveryOrderOut::create([
            'do_number' => 'DO-OUT-ARRIVAL-ONCE',
            'project_id' => $project->id,
            'source_warehouse_id' => $warehouse->id,
            'delivery_location' => 'Site Test',
            'do_date' => today()->toDateString(),
            'recipient_name' => 'PIC Test',
            'dispatcher_user_id' => $user->id,
            'status' => 'in_transit',
        ]);

        app(ConfirmDeliveryOrderOutArrival::class)->handle($doOut, today()->toDateString());

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ConfirmDeliveryOrderOutArrival::class)->handle($doOut->fresh(), today()->toDateString());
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
