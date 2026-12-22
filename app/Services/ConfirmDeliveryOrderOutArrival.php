<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ConfirmDeliveryOrderOutArrival
{
    public function handle(DeliveryOrderOut $deliveryOrderOut, string $arrivalDate, ?string $notes = null): void
    {
        Gate::authorize('confirmArrival', $deliveryOrderOut);

        Validator::make(
            ['tanggal_tiba_di_site' => $arrivalDate, 'do_date' => $deliveryOrderOut->do_date?->toDateString()],
            [
                'tanggal_tiba_di_site' => ['required', 'date_format:Y-m-d', 'after_or_equal:do_date', 'before_or_equal:today'],
            ],
            [
                'tanggal_tiba_di_site.after_or_equal' => 'Tanggal tiba tidak boleh sebelum tanggal pengiriman.',
                'tanggal_tiba_di_site.before_or_equal' => 'Tanggal tiba tidak boleh melebihi hari ini.',
            ],
        )->validate();

        DB::transaction(function () use ($deliveryOrderOut, $arrivalDate, $notes): void {
            $record = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderOut->getKey());

            if ($record->status !== 'in_transit' || $record->tanggal_tiba_di_site !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Kedatangan hanya dapat dikonfirmasi satu kali saat DO berstatus Dalam Perjalanan.',
                ]);
            }

            $record->update([
                'status' => 'arrived',
                'tanggal_tiba_di_site' => $arrivalDate,
                'site_arrival_notes' => filled($notes) ? trim($notes) : null,
            ]);
        });
    }
}
