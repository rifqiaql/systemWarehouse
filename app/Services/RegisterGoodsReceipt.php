<?php

namespace App\Services;

use App\Models\ConsumableStock;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\ToolAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterGoodsReceipt
{
    public function handle(array $data, ?int $receiverId): GoodsReceipt
    {
        return DB::transaction(function () use ($data, $receiverId): GoodsReceipt {
            $consumables = collect($data['consumable_items'] ?? [])->values();
            $toolAssets = collect($data['tool_assets'] ?? [])->values();

            if ($consumables->isEmpty() && $toolAssets->isEmpty()) {
                throw ValidationException::withMessages([
                    'consumable_items' => 'Tambahkan minimal satu material atau unit alat/mesin.',
                ]);
            }

            $assetTags = $toolAssets->pluck('asset_tag')->map(fn ($tag) => mb_strtolower(trim((string) $tag)));
            if ($assetTags->contains('') || $assetTags->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'tool_assets' => 'Setiap unit harus memiliki Asset Tag yang unik.',
                ]);
            }

            if ($assetTags->isNotEmpty() && ToolAsset::query()
                ->whereIn(DB::raw('LOWER(asset_tag)'), $assetTags->all())
                ->exists()) {
                throw ValidationException::withMessages([
                    'tool_assets' => 'Asset Tag sudah digunakan oleh unit alat/mesin lain.',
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
                if (! $item || $item->type !== 'consumable') {
                    throw ValidationException::withMessages([
                        'consumable_items' => 'Pilih Master Item bertipe consumable untuk baris material.',
                    ]);
                }

                $receipt->consumableItems()->create([
                    'item_id' => $item->id,
                    'qty_received' => $quantity,
                ]);

                ConsumableStock::query()->insertOrIgnore([
                    'item_id' => $item->id,
                    'warehouse_id' => $receipt->warehouse_id,
                    'quantity' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $stock = ConsumableStock::query()
                    ->where('item_id', $item->id)
                    ->where('warehouse_id', $receipt->warehouse_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $stock->increment('quantity', $quantity);
            }

            foreach ($toolAssets as $assetData) {
                $item = Item::query()->lockForUpdate()->find($assetData['item_id'] ?? null);
                $assetTag = trim((string) ($assetData['asset_tag'] ?? ''));

                if (! $item || $item->type !== 'tool' || $assetTag === '') {
                    throw ValidationException::withMessages([
                        'tool_assets' => 'Pilih Master Item alat/mesin dan isi Asset Tag untuk setiap unit.',
                    ]);
                }

                $asset = ToolAsset::query()->create([
                    'item_id' => $item->id,
                    'current_warehouse_id' => $receipt->warehouse_id,
                    'asset_tag' => $assetTag,
                    'serial_number' => filled($assetData['serial_number'] ?? null) ? trim($assetData['serial_number']) : null,
                    'ownership_type' => 'owned',
                    'current_status' => 'available',
                    'condition_note' => filled($assetData['condition_note'] ?? null) ? trim($assetData['condition_note']) : null,
                ]);

                $receipt->toolItems()->create([
                    'item_id' => $item->id,
                    'tool_asset_id' => $asset->id,
                ]);
            }

            return $receipt->load(['warehouse', 'receiver', 'consumableItems.item', 'toolItems.item', 'toolItems.toolAsset']);
        });
    }
}
