<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterGoodsReceipt
{
    public function handle(array $data, ?int $receiverId): GoodsReceipt
    {
        return DB::transaction(function () use ($data, $receiverId): GoodsReceipt {
            $consumables = collect($data['consumable_items'] ?? [])->values();
            if ($consumables->isEmpty()) {
                throw ValidationException::withMessages([
                    'consumable_items' => 'Tambahkan minimal satu item barang yang diterima.',
                ]);
            }

            $receipt = GoodsReceipt::query()->create([
                'receipt_number' => $data['receipt_number'],
                'warehouse_id' => $data['warehouse_id'],
                'received_by_user_id' => $receiverId,
                'received_at' => $data['received_at'],
                'supplier_name' => $data['supplier_name'] ?? null,
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($consumables as $line) {
                $quantity = filter_var($line['qty_received'] ?? null, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1) {
                    throw ValidationException::withMessages([
                        'consumable_items' => 'Jumlah material yang diterima harus berupa bilangan bulat minimal 1.',
                    ]);
                }

                $item = Item::query()->lockForUpdate()->find($line['item_id'] ?? null);
                if (! $item) {
                    throw ValidationException::withMessages([
                        'consumable_items' => 'Pilih Master Item yang valid untuk baris stok.',
                    ]);
                }

                $receipt->consumableItems()->create([
                    'item_id' => $item->id,
                    'storage_location' => trim((string) ($line['storage_location'] ?? '')),
                    'condition' => $line['condition'] ?? 'good',
                    'qty_received' => $quantity,
                ]);
                $condition = (string) ($line['condition'] ?? 'good');
                if (! in_array($condition, ['good', 'damaged'], true)) {
                    throw ValidationException::withMessages(['consumable_items' => 'Pilih kondisi barang yang valid.']);
                }
                app(ChangeInventoryStock::class)->change(
                    (int) $item->id,
                    (int) $receipt->warehouse_id,
                    $quantity,
                    'goods_receipt',
                    trim((string) ($line['storage_location'] ?? '')),
                    $condition,
                    $receipt,
                    $receiverId,
                    "Penerimaan {$receipt->receipt_number}",
                );
            }

            return $receipt->load(['warehouse', 'receiver', 'consumableItems.item']);
        });
    }
}
