<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\DoOutConsumableItem;
use App\Models\DoReturnConsumableItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class ProcessDeliveryOrderReturn
{
    public function handle(DeliveryOrderReturn $deliveryOrderReturn, string $arrivalDate, ?string $notes = null): void
    {
        Gate::authorize('confirmArrival', $deliveryOrderReturn);

        Validator::make(
            [
                'tanggal_tiba_di_workshop' => $arrivalDate,
                'tanggal_kirim_dari_site' => $deliveryOrderReturn->tanggal_kirim_dari_site?->toDateString(),
            ],
            [
                'tanggal_tiba_di_workshop' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_kirim_dari_site', 'before_or_equal:today'],
            ],
            [
                'tanggal_tiba_di_workshop.after_or_equal' => 'Tanggal tiba di workshop tidak boleh sebelum tanggal kirim dari site.',
                'tanggal_tiba_di_workshop.before_or_equal' => 'Tanggal tiba di workshop tidak boleh melebihi hari ini.',
            ],
        )->validate();

        DB::transaction(function () use ($deliveryOrderReturn, $arrivalDate, $notes): void {
            $record = DeliveryOrderReturn::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderReturn->getKey());

            $doOut = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($record->do_out_id);

            if ($record->status !== 'in_transit' || $record->return_date !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Kedatangan DO Return hanya dapat dikonfirmasi satu kali saat status Dalam Perjalanan.',
                ]);
            }

            if (! in_array($doOut->status, ['arrived', 'dispatched', 'partially_returned'], true)) {
                throw ValidationException::withMessages(['do_out_id' => 'DO Out ini sudah selesai dan tidak menerima transaksi return baru.']);
            }

            if ($record->return_sequence === null) {
                $nextSequence = (DeliveryOrderReturn::query()
                    ->where('do_out_id', $doOut->id)
                    ->max('return_sequence') ?? 0) + 1;

                $record->update(['return_sequence' => $nextSequence]);
            }

            $consumableLines = $record->consumableItems()->get();
            if ($consumableLines->isEmpty()) {
                throw ValidationException::withMessages([
                    'consumableItems' => 'DO Return harus memiliki setidaknya satu item yang dikembalikan.',
                ]);
            }

            $totals = $consumableLines->groupBy(fn ($line) => $line->do_out_consumable_item_id . '|' . $line->return_condition . '|' . $line->storage_location);

            foreach ($consumableLines->groupBy('do_out_consumable_item_id') as $outLineId => $lines) {
                $outLine = DoOutConsumableItem::query()
                    ->where('do_out_id', $doOut->id)
                    ->lockForUpdate()
                    ->find($outLineId);
                $reservedQuantity = DoReturnConsumableItem::query()
                    ->where('do_out_consumable_item_id', $outLineId)
                    ->whereHas('deliveryOrderReturn', fn ($query) => $query
                        ->where('do_out_id', $doOut->id)
                        ->where('status', 'in_transit'))
                    ->sum('qty_returned');

                if (! $outLine || ($outLine->qty_returned + $reservedQuantity) > $outLine->qty_dispatched) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Jumlah return aktif melebihi sisa item yang dikirim pada DO Out.',
                    ]);
                }
            }

            foreach ($totals as $groupKey => $lines) {
                [$outLineId, $condition, $location] = explode('|', $groupKey, 3);
                $quantity = $lines->sum('qty_returned');
                $outLine = DoOutConsumableItem::query()
                    ->where('do_out_id', $doOut->id)
                    ->lockForUpdate()
                    ->find($outLineId);

                if (! $outLine || $quantity < 1 || ($outLine->qty_returned + $quantity) > $outLine->qty_dispatched) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Jumlah kembali melebihi sisa item yang dikirim pada DO Out.',
                    ]);
                }

                $outLine->increment('qty_returned', $quantity);
                if (! in_array($condition, ['good', 'damaged'], true)) {
                    throw ValidationException::withMessages(['consumableItems' => 'Kondisi barang kembali tidak valid.']);
                }
                $restoreWarehouseId = (int) ($outLine->warehouse_id
                    ?? $doOut->source_warehouse_id
                    ?? $record->destination_warehouse_id
                    ?? 0);

                if ($restoreWarehouseId < 1) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Gudang asal barang pada DO Out tidak tercatat. Periksa DO Out sebelum mengonfirmasi return.',
                    ]);
                }

                app(ChangeInventoryStock::class)->change(
                    (int) $outLine->item_id,
                    $restoreWarehouseId,
                    (int) $quantity,
                    'delivery_order_return',
                    $location,
                    $condition,
                    $record,
                    auth()->id(),
                    "Pengembalian {$record->return_number}",
                );
            }

            $hasOutstandingConsumables = DoOutConsumableItem::query()
                ->where('do_out_id', $doOut->id)
                ->whereColumn('qty_returned', '<', 'qty_dispatched')
                ->exists();

            $isResolved = ! $hasOutstandingConsumables;

            $doOut->update([
                'status' => ! $isResolved
                    ? 'partially_returned'
                    : 'fully_returned',
            ]);

            $record->update([
                'status' => 'received',
                'return_date' => $arrivalDate,
                'site_arrival_notes' => filled($notes) ? trim($notes) : null,
            ]);
        });
    }
}
