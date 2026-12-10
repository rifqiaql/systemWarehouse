<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\DoOutConsumableItem;
use App\Models\DoOutToolItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseDeliveryOrderOut
{
    /** @param array<int, array{qty_consumed: int|string, qty_lost: int|string}> $dispositions */
    public function handle(DeliveryOrderOut $deliveryOrderOut, array $dispositions, int $userId, ?string $notes = null): void
    {
        DB::transaction(function () use ($deliveryOrderOut, $dispositions, $userId, $notes): void {
            $doOut = DeliveryOrderOut::query()->lockForUpdate()->findOrFail($deliveryOrderOut->getKey());

            if (! in_array($doOut->status, ['dispatched', 'partially_returned'], true)) {
                throw ValidationException::withMessages(['status' => 'DO Out ini sudah tidak berstatus aktif.']);
            }

            if (DoOutToolItem::query()->where('do_out_id', $doOut->id)->where('status', 'on_site')->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Masih ada alat/mesin di lapangan. Catat pengembaliannya atau tandai hilang melalui transaksi DO Return sebelum menyelesaikan DO.',
                ]);
            }

            $lines = DoOutConsumableItem::query()
                ->where('do_out_id', $doOut->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $expectedIds = $lines->filter(fn (DoOutConsumableItem $line): bool => $line->qty_dispatched > $line->qty_returned)
                ->pluck('id')->map(fn ($id): string => (string) $id)->all();
            $providedIds = collect($dispositions)->keys()->map(fn ($id): string => (string) $id)->all();
            sort($expectedIds);
            sort($providedIds);

            if ($expectedIds !== $providedIds) {
                throw ValidationException::withMessages([
                    'status' => 'Daftar sisa consumable berubah. Muat ulang halaman lalu ulangi penyelesaian DO.',
                ]);
            }

            foreach ($lines as $line) {
                $remaining = $line->qty_dispatched - $line->qty_returned;
                if ($remaining < 1) {
                    continue;
                }

                $consumed = filter_var($dispositions[$line->id]['qty_consumed'] ?? null, FILTER_VALIDATE_INT);
                $lost = filter_var($dispositions[$line->id]['qty_lost'] ?? null, FILTER_VALIDATE_INT);

                if ($consumed === false || $lost === false || $consumed < 0 || $lost < 0 || $consumed + $lost !== $remaining) {
                    throw ValidationException::withMessages([
                        'status' => "Sisa {$line->item?->name} harus dialokasikan seluruhnya sebagai terpakai atau hilang.",
                    ]);
                }

                $line->update(['qty_consumed' => $consumed, 'qty_lost' => $lost]);
            }

            $doOut->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by_user_id' => $userId,
                'closure_notes' => $notes,
            ]);
        });
    }
}
