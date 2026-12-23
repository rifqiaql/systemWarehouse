<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;

class PdfController extends Controller
{
    public function deliveryOrderOut(DeliveryOrderOut $do)
    {
        Gate::authorize('view', $do);
        $do->load(['sourceWarehouse', 'project.client', 'dispatcher', 'consumableItems.item', 'consumableItems.warehouse']);

        $pdf = Pdf::loadView('pdf.delivery_order_out', compact('do'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Surat-Jalan-{$do->do_number}.pdf");
    }

    public function deliveryOrderReturn(DeliveryOrderReturn $ret)
    {
        Gate::authorize('view', $ret);
        $ret->load(['destinationWarehouse', 'deliveryOrderOut.project', 'deliveryOrderOut.sourceWarehouse', 'receiver',
            'consumableItems.item', 'consumableItems.deliveryOrderOutItem.warehouse']);

        $pdf = Pdf::loadView('pdf.delivery_order_return', compact('ret'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Bukti-Kembali-{$ret->return_number}.pdf");
    }
}
