<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegisterGoodsReceipt
{
    public function handle(array $data, ?int $receiverId): GoodsReceipt
    {
        Gate::authorize('create', GoodsReceipt::class);
        $receiverId = (int) auth()->id();

        return DB::transaction(function () use ($data, $receiverId): GoodsReceipt {
            $items = collect($data['items'] ?? [])->values();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Tambahkan minimal satu item barang yang diterima.',
                ]);
            }

            $seen = [];
            $items = $items->map(function (array $line, int $index) use (&$seen): array {
                $itemId = filter_var($line['item_id'] ?? null, FILTER_VALIDATE_INT);
                if ($itemId === false || $itemId < 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.item_id" => 'Pilih Master Item yang valid.',
                    ]);
                }

                $quantity = filter_var($line['qty_received'] ?? null, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.qty_received" => 'Jumlah diterima harus berupa bilangan bulat minimal 1.',
                    ]);
                }

                $location = mb_strtoupper(trim((string) ($line['storage_location'] ?? '')));
                $condition = (string) ($line['condition'] ?? 'good');
                if (! in_array($condition, ['good', 'damaged'], true)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.condition" => 'Pilih kondisi barang yang valid.',
                    ]);
                }

                $combination = json_encode([(int) $itemId, $location, $condition], JSON_THROW_ON_ERROR);
                if (isset($seen[$combination])) {
                    throw ValidationException::withMessages([
                        "items.{$index}.item_id" => 'Item dengan sublokasi dan kondisi yang sama sudah ada. Gabungkan jumlahnya pada satu baris.',
                    ]);
                }
                $seen[$combination] = true;

                return [
                    'item_id' => (int) $itemId,
                    'qty_received' => (int) $quantity,
                    'storage_location' => $location,
                    'condition' => $condition,
                ];
            });

            $warehouse = Warehouse::query()->findOrFail($data['warehouse_id'] ?? null);
            Gate::authorize('view', $warehouse);

            $receipt = GoodsReceipt::query()->create([
                'receipt_number' => $data['receipt_number'],
                'warehouse_id' => $data['warehouse_id'],
                'received_by_user_id' => $receiverId,
                'received_at' => $data['received_at'],
                'supplier_name' => $data['supplier_name'] ?? null,
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $line) {
                $item = Item::query()->lockForUpdate()->find($line['item_id'] ?? null);
                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => 'Pilih Master Item yang valid untuk baris stok.',
                    ]);
                }

                $receipt->items()->create([
                    'item_id' => $item->id,
                    'storage_location' => $line['storage_location'],
                    'condition' => $line['condition'],
                    'qty_received' => $line['qty_received'],
                ]);
                app(ChangeInventoryStock::class)->change(
                    (int) $item->id,
                    (int) $receipt->warehouse_id,
                    (int) $line['qty_received'],
                    'goods_receipt',
                    $line['storage_location'],
                    $line['condition'],
                    $receipt,
                    $receiverId,
                    "Penerimaan {$receipt->receipt_number}",
                );
            }

            return $receipt->load(['warehouse', 'receiver', 'items.item']);
        });
    }
}
