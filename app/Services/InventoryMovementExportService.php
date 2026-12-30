<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\GoodsReceipt;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryMovementExportService
{
    public static function export(Builder $query): StreamedResponse
    {
        Gate::authorize('viewAny', InventoryMovement::class);

        $filename = 'Riwayat_Stok_Seluruh_Gudang_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($query): void {
            $movements = (clone $query)->with(['item', 'warehouse', 'user', 'reference'])->get();
            $warehouseIds = $movements->flatMap(function (InventoryMovement $movement): array {
                if (! $movement->reference instanceof WarehouseTransfer) {
                    return [];
                }

                return [$movement->reference->source_warehouse_id, $movement->reference->destination_warehouse_id];
            })->unique()->filter()->values();
            $warehouseNames = Warehouse::query()->whereIn('id', $warehouseIds)->pluck('name', 'id');

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Riwayat Stok');
            $sheet->setShowGridLines(false);

            $headers = [
                'No.', 'Tanggal', 'Aktivitas', 'No. Transaksi', 'Gudang', 'Gudang Pasangan',
                'Kode Item', 'Nama Barang', 'Sublokasi', 'Kondisi', 'Sebelum', 'Perubahan',
                'Sesudah', 'Satuan', 'Petugas', 'Catatan / Alasan',
            ];
            $lastColumn = 'P';
            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->setCellValue('A1', 'PT. WAS — RIWAYAT STOK SELURUH GUDANG');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C94B20');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(30);
            $sheet->mergeCells("A2:{$lastColumn}2");
            $sheet->setCellValue('A2', 'Diekspor ' . now()->format('d/m/Y H:i') . ' | Mutasi tampil sebagai dua sisi transaksi dengan nomor mutasi yang sama.');
            $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            foreach ($headers as $index => $header) {
                $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '4';
                $sheet->setCellValue($coordinate, $header);
            }
            $sheet->getStyle("A4:{$lastColumn}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle("A4:{$lastColumn}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('374151');
            $sheet->getStyle("A4:{$lastColumn}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(4)->setRowHeight(24);
            $sheet->freezePane('A5');

            $row = 5;
            foreach ($movements as $index => $movement) {
                $activity = self::activityLabel($movement->movement_type);
                $reference = self::referenceNumber($movement);
                $counterpart = '-';
                if ($movement->reference instanceof WarehouseTransfer) {
                    $transfer = $movement->reference;
                    $counterpartId = $movement->movement_type === 'warehouse_transfer_out'
                        ? $transfer->destination_warehouse_id
                        : $transfer->source_warehouse_id;
                    $counterpart = $warehouseNames->get($counterpartId, '-');
                    $activity .= $movement->movement_type === 'warehouse_transfer_out' ? ' (asal)' : ' (tujuan)';
                }

                $values = [
                    $index + 1,
                    $movement->effective_date?->format('d/m/Y') ?? ($movement->created_at ? $movement->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-'),
                    $activity,
                    $reference ?? '-',
                    $movement->warehouse?->name ?? '-',
                    $counterpart,
                    $movement->item?->item_code ?? '-',
                    $movement->item?->name ?? '-',
                    $movement->storage_location ?: 'Umum',
                    self::conditionLabel($movement->condition),
                    $movement->quantity_after - $movement->quantity_change,
                    $movement->quantity_change,
                    $movement->quantity_after,
                    $movement->item?->unit ?? '-',
                    $movement->user?->name ?? 'Sistem',
                    $movement->notes ?? '-',
                ];

                foreach ($values as $column => $value) {
                    $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column + 1) . $row;
                    if (in_array($column, [0, 10, 11, 12], true)) {
                        $sheet->setCellValue($coordinate, $value);
                    } else {
                        $sheet->setCellValueExplicit($coordinate, (string) $value, DataType::TYPE_STRING);
                    }
                }

                if ($row % 2 === 0) {
                    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF8F4');
                }
                $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E5E7EB');
                $sheet->getStyle("A{$row}:A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K{$row}:M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }

            $sheet->setAutoFilter("A4:{$lastColumn}" . max(4, $row - 1));
            $widths = ['A' => 8, 'B' => 19, 'C' => 24, 'D' => 25, 'E' => 24, 'F' => 24, 'G' => 18, 'H' => 42, 'I' => 18, 'J' => 14, 'K' => 12, 'L' => 12, 'M' => 12, 'N' => 12, 'O' => 22, 'P' => 48];
            foreach ($widths as $column => $width) {
                $sheet->getColumnDimension($column)->setWidth($width);
            }
            if ($row > 5) {
                $sheet->getStyle("A5:{$lastColumn}" . ($row - 1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
                $sheet->getStyle("H5:H" . ($row - 1))->getAlignment()->setWrapText(true);
                $sheet->getStyle("P5:P" . ($row - 1))->getAlignment()->setWrapText(true);
            }

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private static function activityLabel(string $type): string
    {
        return match ($type) {
            'goods_receipt' => 'Barang masuk',
            'delivery_order_out' => 'DO Out',
            'delivery_order_cancelled' => 'Pembatalan DO',
            'delivery_order_return' => 'DO Return',
            'warehouse_transfer_out' => 'Mutasi keluar',
            'warehouse_transfer_in' => 'Mutasi masuk',
            'stock_adjustment' => 'Penyesuaian stok',
            'condition_change' => 'Perubahan kondisi',
            'opening_balance', 'legacy_opening_balance' => 'Saldo awal',
            default => str($type)->replace('_', ' ')->title()->toString(),
        };
    }

    private static function conditionLabel(?string $condition): string
    {
        return match ($condition) {
            'good' => 'Baik',
            'damaged' => 'Rusak',
            null, '' => '-',
            default => $condition,
        };
    }

    private static function referenceNumber(InventoryMovement $movement): ?string
    {
        $reference = $movement->reference;

        return match (true) {
            $reference instanceof DeliveryOrderOut => $reference->do_number,
            $reference instanceof DeliveryOrderReturn => $reference->return_number,
            $reference instanceof GoodsReceipt => $reference->receipt_number,
            $reference instanceof WarehouseTransfer => $reference->transfer_number,
            $movement->movement_type === 'stock_adjustment' && $movement->reference_id !== null => 'Penyesuaian #' . $movement->reference_id,
            default => null,
        };
    }
}
