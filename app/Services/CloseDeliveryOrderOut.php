<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\DoOutConsumableItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CloseDeliveryOrderOut
{
    /** @param array<int, array{qty_consumed: int|string, qty_lost: int|string}> $dispositions */
    public function handle(DeliveryOrderOut $deliveryOrderOut, array $dispositions, int $userId, ?string $notes = null): void
    {
        Gate::authorize('close', $deliveryOrderOut);
        $userId = (int) auth()->id();

        DB::transaction(function () use ($deliveryOrderOut, $dispositions, $userId, $notes): void {
            $doOut = DeliveryOrderOut::query()->lockForUpdate()->findOrFail($deliveryOrderOut->getKey());

            if (! in_array($doOut->status, ['arrived', 'dispatched', 'partially_returned'], true)) {
                throw ValidationException::withMessages(['status' => 'DO Out ini sudah tidak berstatus aktif.']);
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
                    'status' => 'Daftar sisa barang berubah. Muat ulang halaman lalu ulangi penyelesaian DO.',
                ]);
            }

            foreach ($lines as $line) {
                $remaining = $line->qty_dispatched - $line->qty_returned;
                if ($remaining < 1) {
                    continue;
                }

                $isTrackableEquipment = in_array($line->item?->type, ['tools', 'machinery'], true);
                $consumed = filter_var($dispositions[$line->id]['qty_consumed'] ?? ($isTrackableEquipment ? 0 : null), FILTER_VALIDATE_INT);
                $lost = filter_var($dispositions[$line->id]['qty_lost'] ?? null, FILTER_VALIDATE_INT);

                if ($consumed === false || $lost === false || $consumed < 0 || $lost < 0 || $consumed + $lost !== $remaining) {
                    throw ValidationException::withMessages([
                        'status' => "Sisa {$line->item?->name} harus dialokasikan seluruhnya sebagai terpakai atau hilang.",
                    ]);
                }

                if ($isTrackableEquipment && $consumed > 0) {
                    throw ValidationException::withMessages([
                        'status' => "{$line->item?->name} adalah alat/mesin; sisa hanya boleh dicatat kembali melalui DO Return atau sebagai hilang.",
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
