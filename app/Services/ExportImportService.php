<?php

namespace App\Services;

use App\Models\DoOutConsumableItem;
use App\Models\DoOutToolItem;
use App\Models\Item;
use App\Models\Project;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportImportService
{
    /**
     * Export master items to a beautifully styled Excel (.xlsx) file.
     */
    public static function exportItems(): StreamedResponse
    {
        $filename = 'Master_Items_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Master Items');

            // Show grid lines explicitly
            $sheet->setShowGridLines(true);

            // 1. Title Banner
            $sheet->mergeCells('A1:I1');
            $sheet->setCellValue('A1', 'PT. WAS LOGISTICS — MASTER DATA ITEMS & STOCK');
            $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(32);

            // Subtitle
            $sheet->mergeCells('A2:I2');
            $sheet->setCellValue('A2', 'Data per tanggal: ' . date('d F Y, H:i') . ' WIB');
            $sheet->getStyle('A2')->getFont()->setSize(9.5)->setItalic(true)->getColor()->setRGB('6B7280');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension(2)->setRowHeight(18);

            // 2. Table Headers
            $headers = [
                'A4' => 'No',
                'B4' => 'Kode Item',
                'C4' => 'Nama Item / Material',
                'D4' => 'Tipe',
                'E4' => 'Satuan',
                'F4' => 'Min. Stok',
                'G4' => 'Stok Tersedia',
                'H4' => 'Status Stok',
                'I4' => 'Deskripsi',
            ];

            foreach ($headers as $cell => $text) {
                $sheet->setCellValue($cell, $text);
            }

            $sheet->getStyle('A4:I4')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A4:I4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2563EB');
            $sheet->getStyle('A4:I4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(4)->setRowHeight(24);

            // 3. Table Rows
            $items = Item::with(['consumableStocks', 'toolAssets'])->orderBy('type')->orderBy('item_code')->get();
            $row = 5;

            foreach ($items as $idx => $item) {
                $totalStock = $item->total_stock;
                $isLow = $totalStock < $item->minimum_stock;
                $statusText = $isLow ? 'KRITIS (DI BAWAH MIN)' : 'AMAN (READY)';

                $sheet->setCellValue("A{$row}", $idx + 1);
                $sheet->setCellValue("B{$row}", $item->item_code);
                $sheet->setCellValue("C{$row}", $item->name);
                $sheet->setCellValue("D{$row}", $item->type === 'consumable' ? 'Consumable' : 'Alat / Mesin');
                $sheet->setCellValue("E{$row}", $item->unit);
                $sheet->setCellValue("F{$row}", $item->minimum_stock);
                $sheet->setCellValue("G{$row}", $totalStock);
                $sheet->setCellValue("H{$row}", $statusText);
                $sheet->setCellValue("I{$row}", $item->description ?: '-');

                // Zebra striping
                if ($row % 2 === 0) {
                    $sheet->getStyle("A{$row}:I{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F9FAFB');
                }

                // Alignments
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Highlight low stock in red
                if ($isLow) {
                    $sheet->getStyle("G{$row}")->getFont()->setBold(true)->getColor()->setRGB('DC2626');
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB('DC2626');
                } else {
                    $sheet->getStyle("H{$row}")->getFont()->getColor()->setRGB('16A34A');
                }

                // Thin border
                $sheet->getStyle("A{$row}:I{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');
                $sheet->getRowDimension($row)->setRowHeight(20);

                $row++;
            }

            // Outer border on headers
            $sheet->getStyle("A4:I4")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('1E3A8A');

            // Auto-fit column widths
            foreach (range('A', 'I') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Import master items from uploaded CSV file.
     */
    public static function importItems(string $filePath): int
    {
        $count = 0;
        if (! file_exists($filePath)) {
            return 0;
        }

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return 0;
        }

        // Read header line
        fgetcsv($handle);

        while (($row = fgetcsv($handle)) !== false) {
            if (empty($row[0]) || empty($row[1])) {
                continue;
            }

            $itemCode = trim($row[0]);
            $name = trim($row[1]);
            $rawType = strtolower(trim($row[2] ?? 'consumable'));
            if (! in_array($rawType, ['tool', 'alat', 'consumable', 'consumable (bahan habis pakai)'], true)) {
                continue;
            }
            $type = in_array($rawType, ['tool', 'alat'], true) ? 'tool' : 'consumable';
            $unit = trim($row[3] ?? 'Pcs');
            $minStock = isset($row[4]) ? (int) $row[4] : 0;
            $description = trim($row[5] ?? '');

            $item = Item::query()->where('item_code', $itemCode)->first();
            if ($item) {
                $item->fill([
                    'name' => $name,
                    'type' => $item->type !== $type && $item->hasOperationalRecords() ? $item->type : $type,
                    'unit' => $unit,
                    'minimum_stock' => $minStock,
                    'description' => $description,
                ])->save();
            } else {
                Item::query()->create([
                    'item_code' => $itemCode,
                    'name' => $name,
                    'type' => $type,
                    'unit' => $unit,
                    'minimum_stock' => $minStock,
                    'description' => $description,
                ]);
            }

            $count++;
        }

        fclose($handle);

        return $count;
    }

    /**
     * Export project material & tool usage report to a beautifully formatted Excel (.xlsx) workbook.
     */
    public static function exportProjectUsage(Project $project): StreamedResponse
    {
        $cleanCode = preg_replace('/[^A-Za-z0-9\-]/', '_', $project->project_code);
        $filename = "Laporan_Pemakaian_{$cleanCode}_" . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($project) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Pemakaian');
            $sheet->setShowGridLines(true);

            // ==========================================
            // 1. HEADER BANNER
            // ==========================================
            $sheet->mergeCells('A1:I1');
            $sheet->setCellValue('A1', 'PT. WAS LOGISTICS — LAPORAN REKAPITULASI PROYEK');
            $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F172A');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(32);

            $sheet->mergeCells('A2:I2');
            $sheet->setCellValue('A2', 'Warehouse & Site Logistics Monitoring System — Generated on ' . date('d F Y, H:i') . ' WIB');
            $sheet->getStyle('A2')->getFont()->setSize(9)->setItalic(true)->getColor()->setRGB('64748B');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension(2)->setRowHeight(18);

            // ==========================================
            // 2. PROJECT INFO CARD
            // ==========================================
            $infoCard = [
                ['A4' => 'KODE PROYEK', 'B4:D4' => $project->project_code, 'F4' => 'STATUS PROYEK', 'G4:I4' => strtoupper($project->status)],
                ['A5' => 'NAMA PROYEK', 'B5:D5' => $project->name, 'F5' => 'TAHUN ANGGARAN', 'G5:I5' => (string) $project->year],
                ['A6' => 'KLIEN / PT', 'B6:D6' => $project->client?->name ?? '-', 'F6' => 'LOKASI SITE', 'G6:I6' => $project->location ?? '-'],
            ];

            foreach ($infoCard as $r) {
                foreach ($r as $pos => $val) {
                    if (str_contains($pos, ':')) {
                        $sheet->mergeCells($pos);
                        $firstCell = explode(':', $pos)[0];
                        $sheet->setCellValue($firstCell, $val);
                        $sheet->getStyle($firstCell)->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('1E293B');
                    } else {
                        $sheet->setCellValue($pos, $val);
                        $sheet->getStyle($pos)->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('475569');
                        $sheet->getStyle($pos)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
                    }
                }
            }

            $sheet->getStyle('A4:D6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            $sheet->getStyle('F4:I6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            $sheet->getRowDimension(4)->setRowHeight(20);
            $sheet->getRowDimension(5)->setRowHeight(20);
            $sheet->getRowDimension(6)->setRowHeight(20);

            // ==========================================
            // 3. SECTION A: ALAT & MESIN
            // ==========================================
            $currRow = 8;
            $sheet->mergeCells("A{$currRow}:G{$currRow}");
            $sheet->setCellValue("A{$currRow}", '  A. HISTORI UNIT ALAT & MESIN (EQUIPMENT DI PROYEK)');
            $sheet->getStyle("A{$currRow}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle("A{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E40AF');
            $sheet->getStyle("A{$currRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($currRow)->setRowHeight(24);

            $currRow++;
            $toolHeaders = [
                'A' => 'No',
                'B' => 'No. Surat Jalan',
                'C' => 'Tanggal Kirim',
                'D' => 'Asset Tag',
                'E' => 'Nama Alat / Mesin',
                'F' => 'Serial Number',
                'G' => 'Status di Site',
            ];

            foreach ($toolHeaders as $col => $text) {
                $sheet->setCellValue("{$col}{$currRow}", $text);
            }

            $sheet->getStyle("A{$currRow}:G{$currRow}")->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('1E3A8A');
            $sheet->getStyle("A{$currRow}:G{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
            $sheet->getStyle("A{$currRow}:G{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$currRow}:G{$currRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('93C5FD');
            $sheet->getRowDimension($currRow)->setRowHeight(22);

            $doOutIds = $project->deliveryOrdersOut()->pluck('id');
            $toolItems = DoOutToolItem::whereIn('do_out_id', $doOutIds)
                ->with(['deliveryOrderOut', 'toolAsset.item'])
                ->get();

            $currRow++;
            if ($toolItems->isEmpty()) {
                $sheet->mergeCells("A{$currRow}:G{$currRow}");
                $sheet->setCellValue("A{$currRow}", 'Belum ada catatan pengiriman alat/mesin ke proyek ini.');
                $sheet->getStyle("A{$currRow}")->getFont()->setItalic(true)->setSize(9.5)->getColor()->setRGB('64748B');
                $sheet->getStyle("A{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$currRow}:G{$currRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                $sheet->getRowDimension($currRow)->setRowHeight(22);
                $currRow++;
            } else {
                foreach ($toolItems as $idx => $t) {
                    $sheet->setCellValue("A{$currRow}", $idx + 1);
                    $sheet->setCellValue("B{$currRow}", $t->deliveryOrderOut?->do_number);
                    $sheet->setCellValue("C{$currRow}", $t->deliveryOrderOut?->do_date?->format('d/m/Y') ?? '-');
                    $sheet->setCellValue("D{$currRow}", $t->toolAsset?->asset_tag);
                    $sheet->setCellValue("E{$currRow}", $t->toolAsset?->item?->name);
                    $sheet->setCellValue("F{$currRow}", $t->toolAsset?->serial_number ?: '-');

                    $statusLabel = match ($t->status) {
                        'on_site' => 'DI LAPANGAN (ON SITE)',
                        'returned' => 'SUDAH KEMBALI',
                        'lost_damaged' => 'HILANG / RUSAK',
                        default => strtoupper($t->status),
                    };
                    $sheet->setCellValue("G{$currRow}", $statusLabel);

                    if ($currRow % 2 === 0) {
                        $sheet->getStyle("A{$currRow}:G{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                    }

                    $sheet->getStyle("A{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$currRow}")->getFont()->setBold(true);
                    $sheet->getStyle("G{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    if ($t->status === 'on_site') {
                        $sheet->getStyle("G{$currRow}")->getFont()->setBold(true)->getColor()->setRGB('D97706'); // Amber
                    } elseif ($t->status === 'returned') {
                        $sheet->getStyle("G{$currRow}")->getFont()->getColor()->setRGB('16A34A'); // Green
                    } else {
                        $sheet->getStyle("G{$currRow}")->getFont()->setBold(true)->getColor()->setRGB('DC2626'); // Red
                    }

                    $sheet->getStyle("A{$currRow}:G{$currRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                    $sheet->getRowDimension($currRow)->setRowHeight(20);
                    $currRow++;
                }
            }

            // ==========================================
            // 4. SECTION B: MATERIAL CONSUMABLE
            // ==========================================
            $currRow += 2;
            $sheet->mergeCells("A{$currRow}:I{$currRow}");
            $sheet->setCellValue("A{$currRow}", '  B. HISTORI MATERIAL CONSUMABLE (BAHAN HABIS PAKAI)');
            $sheet->getStyle("A{$currRow}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle("A{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('047857');
            $sheet->getStyle("A{$currRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($currRow)->setRowHeight(24);

            $currRow++;
            $consumableHeaders = [
                'A' => 'No',
                'B' => 'No. Surat Jalan',
                'C' => 'Tanggal Kirim',
                'D' => 'Kode Item',
                'E' => 'Nama Material',
                'F' => 'Qty Terkirim',
                'G' => 'Sisa Kembali',
                'H' => 'Pemakaian Bersih (Net)',
                'I' => 'Satuan',
            ];

            foreach ($consumableHeaders as $col => $text) {
                $sheet->setCellValue("{$col}{$currRow}", $text);
            }

            $sheet->getStyle("A{$currRow}:I{$currRow}")->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('065F46');
            $sheet->getStyle("A{$currRow}:I{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D1FAE5');
            $sheet->getStyle("A{$currRow}:I{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$currRow}:I{$currRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('6EE7B7');
            $sheet->getRowDimension($currRow)->setRowHeight(22);

            $consumableItems = DoOutConsumableItem::whereIn('do_out_id', $doOutIds)
                ->with(['deliveryOrderOut', 'item'])
                ->get();

            $currRow++;
            $startConsumableDataRow = $currRow;

            if ($consumableItems->isEmpty()) {
                $sheet->mergeCells("A{$currRow}:I{$currRow}");
                $sheet->setCellValue("A{$currRow}", 'Belum ada catatan pengiriman material consumable ke proyek ini.');
                $sheet->getStyle("A{$currRow}")->getFont()->setItalic(true)->setSize(9.5)->getColor()->setRGB('64748B');
                $sheet->getStyle("A{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$currRow}:I{$currRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                $sheet->getRowDimension($currRow)->setRowHeight(22);
                $currRow++;
            } else {
                foreach ($consumableItems as $idx => $c) {
                    $netUsage = $c->qty_dispatched - $c->qty_returned;

                    $sheet->setCellValue("A{$currRow}", $idx + 1);
                    $sheet->setCellValue("B{$currRow}", $c->deliveryOrderOut?->do_number);
                    $sheet->setCellValue("C{$currRow}", $c->deliveryOrderOut?->do_date?->format('d/m/Y') ?? '-');
                    $sheet->setCellValue("D{$currRow}", $c->item?->item_code);
                    $sheet->setCellValue("E{$currRow}", $c->item?->name);
                    $sheet->setCellValue("F{$currRow}", $c->qty_dispatched);
                    $sheet->setCellValue("G{$currRow}", $c->qty_returned);
                    $sheet->setCellValue("H{$currRow}", "=F{$currRow}-G{$currRow}");
                    $sheet->setCellValue("I{$currRow}", $c->item?->unit);

                    if ($currRow % 2 === 0) {
                        $sheet->getStyle("A{$currRow}:I{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
                    }

                    $sheet->getStyle("A{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("G{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("H{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("H{$currRow}")->getFont()->setBold(true);
                    $sheet->getStyle("I{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $sheet->getStyle("A{$currRow}:I{$currRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                    $sheet->getRowDimension($currRow)->setRowHeight(20);
                    $currRow++;
                }

                // Summary Row
                $endConsumableDataRow = $currRow - 1;
                $sheet->mergeCells("A{$currRow}:E{$currRow}");
                $sheet->setCellValue("A{$currRow}", 'TOTAL AKUMULASI MATERIAL');
                $sheet->setCellValue("F{$currRow}", "=SUM(F{$startConsumableDataRow}:F{$endConsumableDataRow})");
                $sheet->setCellValue("G{$currRow}", "=SUM(G{$startConsumableDataRow}:G{$endConsumableDataRow})");
                $sheet->setCellValue("H{$currRow}", "=SUM(H{$startConsumableDataRow}:H{$endConsumableDataRow})");
                $sheet->setCellValue("I{$currRow}", 'Total Unit');

                $sheet->getStyle("A{$currRow}:I{$currRow}")->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('0F172A');
                $sheet->getStyle("A{$currRow}:I{$currRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
                $sheet->getStyle("A{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("F{$currRow}:H{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("I{$currRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle("A{$currRow}:I{$currRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('94A3B8');
                $sheet->getStyle("A{$currRow}:I{$currRow}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE)->getColor()->setRGB('0F172A');
                $sheet->getRowDimension($currRow)->setRowHeight(22);
            }

            // ==========================================
            // 5. AUTO FIT COLUMN WIDTHS
            // ==========================================
            foreach (range('A', 'I') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
