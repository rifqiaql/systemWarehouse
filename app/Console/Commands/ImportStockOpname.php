<?php

namespace App\Console\Commands;

use App\Models\ConsumableStock;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class ImportStockOpname extends Command
{
    protected $signature = 'stock-opname:import
        {file : Path to the source .xlsx workbook}
        {--commit : Apply the validated opening balances; otherwise run a preview only}
        {--as-of= : Effective date for the opening balance (YYYY-MM-DD), required with --commit}
        {--report= : CSV path for rows held out of the import}';

    protected $description = 'Preview or import opening stock from the Stock Opname Update worksheet.';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("Workbook not found: {$file}");
            return self::FAILURE;
        }

        $asOf = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $this->option('as-of'));
        if ($this->option('commit') && (! $asOf || $asOf->format('Y-m-d') !== $this->option('as-of'))) {
            $this->error('--as-of=YYYY-MM-DD is required when using --commit.');
            return self::FAILURE;
        }

        try {
            [$balances, $warnings, $sourceRows] = $this->parseWorkbook($file);
        } catch (Throwable $exception) {
            $this->error('Could not read workbook: ' . $exception->getMessage());
            return self::FAILURE;
        }

        try {
            $reportPath = $this->writeHeldRowsReport($warnings);
        } catch (Throwable $exception) {
            $this->error('Could not write the held-row report: ' . $exception->getMessage());
            return self::FAILURE;
        }

        $this->info('Stock Opname opening-balance preview');
        $this->line('Source rows: ' . $sourceRows);
        $this->line('Aggregated item/location balances: ' . count($balances));
        $this->line('Total quantity: ' . collect($balances)->sum('quantity'));
        $this->line('Skipped/held rows: ' . count($warnings));
        if ($warnings) {
            $this->line('Held-row report: ' . $reportPath);
            $this->table(['Held reason', 'Rows'], collect($warnings)->groupBy('reason')->map(fn ($rows, $reason) => [$reason, $rows->count()])->values()->all());
        }
        $this->table(['Category', 'Master Items', 'Quantity'], collect($balances)->groupBy('type')->map(fn ($rows, $type) => [
            $type, $rows->pluck('item_code')->unique()->count(), $rows->sum('quantity'),
        ])->values()->all());
        $this->table(['Warehouse', 'Item/location balances', 'Quantity'], collect($balances)->groupBy('warehouse_code')->map(fn ($rows, $warehouse) => [
            $warehouse, $rows->count(), $rows->sum('quantity'),
        ])->values()->all());

        if ($warnings) {
            $this->table(['Source row', 'Reason', 'Code', 'Location'], array_map(
                fn (array $warning): array => [$warning['row'], $warning['reason'], $warning['code'], $warning['location']],
                array_slice($warnings, 0, 50),
            ));
            if (count($warnings) > 50) {
                $this->warn('Only the first 50 held rows are shown.');
            }
        }

        if (! $balances) {
            $this->error('No valid item/location balances remain to import.');
            return self::FAILURE;
        }

        if (! $this->option('commit')) {
            $this->comment('Preview only. No database records were changed.');
            $this->line('Preview only. To import valid balances, use --commit --as-of=YYYY-MM-DD after confirming the real stock count date.');
            return self::SUCCESS;
        }

        try {
            DB::transaction(function () use ($balances): void {
                $warehouses = [];
                foreach (range(1, 7) as $number) {
                    $code = "GD-{$number}";
                    $warehouse = Warehouse::query()->firstOrCreate(
                        ['code' => $code],
                        ['name' => "Gudang GD {$number}", 'type' => 'building'],
                    );
                    $warehouses["GD {$number}"] = $warehouse;
                }

                $items = [];
                foreach ($balances as $balance) {
                    $item = $items[$balance['item_code']] ?? Item::query()
                        ->where('item_code', $balance['item_code'])
                        ->lockForUpdate()
                        ->first();

                    if (! $item) {
                        $item = Item::query()->create([
                            'item_code' => $balance['item_code'],
                            'name' => $balance['name'],
                            'type' => $balance['type'],
                            'unit' => $balance['unit'],
                            'minimum_stock' => 0,
                            'description' => $balance['description'],
                        ]);
                    } elseif ($item->hasOperationalRecords() && ! $this->compatibleLegacyType($item->type, $balance['type'])) {
                        throw new \RuntimeException("Item {$balance['item_code']} already has operational history under type {$item->type}; resolve category before import.");
                    } else {
                        $item->update([
                            'name' => $balance['name'],
                            'type' => $balance['type'],
                            'unit' => $balance['unit'],
                            'description' => $balance['description'],
                        ]);
                    }
                    $items[$balance['item_code']] = $item;
                }

                foreach ($balances as $balance) {
                    $item = $items[$balance['item_code']];
                    $warehouse = $warehouses[$balance['warehouse_code']];
                    $existing = ConsumableStock::query()
                        ->where('item_id', $item->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('storage_location', $balance['storage_location'])
                        ->where('condition', 'good')
                        ->lockForUpdate()
                        ->first();

                    if ($existing && $existing->quantity > 0) {
                        throw new \RuntimeException("Opening balance already exists for {$balance['item_code']} at {$balance['warehouse_code']} {$balance['storage_location']}. Import is stopped to prevent double counting.");
                    }
                    if (InventoryMovement::query()->where('item_id', $item->id)->where('warehouse_id', $warehouse->id)
                        ->where('storage_location', $balance['storage_location'])->where('movement_type', 'opening_balance')->exists()) {
                        throw new \RuntimeException("Opening balance was already imported for {$balance['item_code']} at {$balance['warehouse_code']} {$balance['storage_location']}.");
                    }

                    ConsumableStock::query()->insertOrIgnore([
                        'item_id' => $item->id,
                        'warehouse_id' => $warehouse->id,
                        'storage_location' => $balance['storage_location'],
                        'condition' => 'good',
                        'quantity' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $stock = ConsumableStock::query()
                        ->where('item_id', $item->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('storage_location', $balance['storage_location'])
                        ->where('condition', 'good')
                        ->lockForUpdate()
                        ->firstOrFail();
                    $stock->update(['quantity' => $balance['quantity']]);

                    InventoryMovement::query()->create([
                        'item_id' => $item->id,
                        'warehouse_id' => $warehouse->id,
                        'storage_location' => $balance['storage_location'],
                        'condition' => 'good',
                        'movement_type' => 'opening_balance',
                        'quantity_change' => $balance['quantity'],
                        'quantity_after' => $balance['quantity'],
                        'effective_date' => $this->option('as-of'),
                        'notes' => 'Imported from Stock Opname 2026 Update workbook.',
                    ]);
                }
            });
        } catch (Throwable $exception) {
            $this->error('Import rolled back: ' . $exception->getMessage());
            return self::FAILURE;
        }

            $this->info('Opening balances imported successfully.');
        return self::SUCCESS;
    }

    /** @return array{array<int, array<string, mixed>>, array<int, array<string, mixed>>, int} */
    private function parseWorkbook(string $file): array
    {
        if (! class_exists(\ZipArchive::class) || ! class_exists(\XMLReader::class)) {
            throw new \RuntimeException('The ZipArchive and XMLReader PHP extensions are required to read this workbook.');
        }

        $archive = new \ZipArchive();
        if ($archive->open($file) !== true) {
            throw new \RuntimeException('The XLSX archive could not be opened.');
        }

        try {
            $workbookXml = $archive->getFromName('xl/workbook.xml');
            $relationsXml = $archive->getFromName('xl/_rels/workbook.xml.rels');
            if ($workbookXml === false || $relationsXml === false) {
                throw new \RuntimeException('The XLSX workbook metadata is missing.');
            }

            $workbook = new \DOMDocument();
            $relations = new \DOMDocument();
            if (! $workbook->loadXML($workbookXml, LIBXML_NONET) || ! $relations->loadXML($relationsXml, LIBXML_NONET)) {
                throw new \RuntimeException('The XLSX workbook metadata is invalid.');
            }

            $sheetPath = null;
            $sheetId = null;
            foreach ($workbook->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 'sheet') as $sheet) {
                if ($sheet->getAttribute('name') === 'Stock Opname  Update') {
                    $sheetId = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                    break;
                }
            }
            if (! $sheetId) {
                throw new \RuntimeException('Worksheet "Stock Opname  Update" was not found.');
            }

            foreach ($relations->getElementsByTagNameNS('http://schemas.openxmlformats.org/package/2006/relationships', 'Relationship') as $relationship) {
                if ($relationship->getAttribute('Id') === $sheetId) {
                    $target = ltrim(str_replace('\\', '/', $relationship->getAttribute('Target')), '/');
                    $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    if (str_contains($sheetPath, 'xl/../')) {
                        throw new \RuntimeException('Unsafe worksheet path in workbook metadata.');
                    }
                    break;
                }
            }
            if (! $sheetPath || ($sheetXml = $archive->getFromName($sheetPath)) === false) {
                throw new \RuntimeException('The target worksheet data is missing.');
            }

            $sharedStrings = [];
            $sharedXml = $archive->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sharedReader = new \XMLReader();
                if (! $sharedReader->XML($sharedXml, null, LIBXML_NONET | LIBXML_COMPACT)) {
                    throw new \RuntimeException('The XLSX shared strings are invalid.');
                }
                while ($sharedReader->read()) {
                    if ($sharedReader->nodeType === \XMLReader::ELEMENT && $sharedReader->localName === 'si') {
                        $node = new \DOMDocument();
                        if ($node->loadXML($sharedReader->readOuterXML(), LIBXML_NONET)) {
                            $text = '';
                            foreach ($node->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 't') as $part) {
                                $text .= $part->textContent;
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
                $sharedReader->close();
            }

            $reader = new \XMLReader();
            if (! $reader->XML($sheetXml, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new \RuntimeException('The target worksheet XML is invalid.');
            }

            $headerRow = null;
            $columns = [];
            $balances = [];
            $itemDefinitions = [];
            $invalidItemCodes = [];
            $itemSourceRows = [];
            $warnings = [];
            $sourceRows = 0;
            while ($reader->read()) {
                if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'row') {
                    continue;
                }
                $rowNumber = (int) $reader->getAttribute('r');
                if ($rowNumber > 10000) {
                    break;
                }
                $rowXml = $reader->readOuterXML();
                $values = $this->readRowValues($rowXml, $sharedStrings);
                if ($headerRow === null) {
                    $normalized = array_map(fn ($value): string => mb_strtolower(trim((string) $value)), $values);
                    if (in_array('description item', $normalized, true) && in_array('qty', $normalized, true) && in_array('barcode number', $normalized, true)) {
                        $headerRow = $rowNumber;
                        foreach ($normalized as $index => $value) {
                            if ($value !== '') $columns[$value] = $index;
                        }
                    }
                    continue;
                }

                if (collect($values)->every(fn ($value) => trim((string) $value) === '')) continue;
                $sourceRows++;
                $name = trim((string) ($values[$columns['description item']] ?? ''));
                $spec = trim((string) ($values[$columns['detail specification']] ?? ''));
                $code = trim((string) ($values[$columns['barcode number']] ?? ''));
                $location = trim((string) ($values[$columns['location']] ?? ''));
                $category = mb_strtolower(trim((string) ($values[$columns['category']] ?? '')));
                $unit = trim((string) ($values[$columns['uom']] ?? ''));
                $quantityValue = $values[$columns['qty']] ?? null;
                $quantity = is_numeric($quantityValue) && (float) $quantityValue >= 0 && floor((float) $quantityValue) === (float) $quantityValue
                    ? (int) $quantityValue
                    : false;

                if (mb_strtolower($location) === 'soon') {
                    $warnings[] = ['row' => $rowNumber, 'reason' => 'Location soon ditahan dari saldo awal', 'code' => $code, 'location' => $location, 'blocking' => false];
                    continue;
                }
                if (str_contains($category, 'land') || str_contains($category, 'building')) {
                    $warnings[] = ['row' => $rowNumber, 'reason' => 'Kategori Land & Building di luar empat kategori yang disepakati', 'code' => $code, 'location' => $location, 'blocking' => false];
                    continue;
                }
                if ($code === '') {
                    $warnings[] = ['row' => $rowNumber, 'reason' => 'Barcode / kode SP kosong; baris ditahan sampai kode resmi tersedia', 'code' => $code, 'location' => $location, 'blocking' => false];
                    continue;
                }
                if (str_starts_with($code, '#')) {
                    $warnings[] = ['row' => $rowNumber, 'reason' => "Barcode / kode SP berisi error Excel ({$code})", 'code' => $code, 'location' => $location, 'blocking' => true];
                    continue;
                }
                $itemSourceRows[$code][] = ['row' => $rowNumber, 'location' => $location];
                if (isset($invalidItemCodes[$code])) {
                    continue;
                }
                if ($name === '' || $unit === '' || $quantity === false) {
                    $warnings[] = ['row' => $rowNumber, 'reason' => 'Nama/satuan/qty kosong atau tidak valid', 'code' => $code, 'location' => $location, 'blocking' => true];
                    continue;
                }

                $type = match (true) {
                    str_contains($category, 'machinery') => 'machinery',
                    str_contains($category, 'tool') => 'tools',
                    str_contains($category, 'consumable') => 'consumable',
                    str_contains($category, 'spare') => 'sparepart',
                    default => null,
                };
                if (! $type) {
                    $warnings[] = ['row' => $rowNumber, 'reason' => "Kategori tidak dikenal: {$category}", 'code' => $code, 'location' => $location, 'blocking' => true];
                    continue;
                }
                if (! preg_match('/^GD\s*-?\s*([1-7])(?:\s*-\s*(.*))?$/i', $location, $locationParts)) {
                    $warnings[] = ['row' => $rowNumber, 'reason' => 'Lokasi gudang tidak dikenali (harus GD 1 sampai GD 7)', 'code' => $code, 'location' => $location, 'blocking' => true];
                    continue;
                }

                $warehouseCode = 'GD ' . $locationParts[1];
                $storageLocation = mb_strtoupper(trim($locationParts[2] ?? ''));
                $key = implode('|', [$code, $warehouseCode, mb_strtolower($storageLocation)]);
                $fullName = $spec !== '' && $spec !== '-' ? "{$name} — {$spec}" : $name;
                $definition = [$fullName, $type, $unit];
                if (isset($itemDefinitions[$code]) && $itemDefinitions[$code] !== $definition) {
                    $invalidItemCodes[$code] = true;
                    continue;
                }
                $itemDefinitions[$code] = $definition;
                if (isset($balances[$key]) && ($balances[$key]['name'] !== $fullName || $balances[$key]['type'] !== $type || $balances[$key]['unit'] !== $unit)) {
                    $warnings[] = ['row' => $rowNumber, 'reason' => 'Kode SP yang sama memiliki nama/kategori/satuan berbeda', 'code' => $code, 'location' => $location, 'blocking' => true];
                    continue;
                }
                $balances[$key] ??= [
                    'item_code' => $code,
                    'name' => $fullName,
                    'type' => $type,
                    'unit' => $unit,
                    'description' => $spec ?: null,
                    'warehouse_code' => $warehouseCode,
                    'storage_location' => $storageLocation,
                    'quantity' => 0,
                ];
                $balances[$key]['quantity'] += (int) $quantity;
            }
            $reader->close();

            if ($headerRow === null) {
                throw new \RuntimeException('Could not locate the Description Item / Qty / Barcode Number header row.');
            }

            foreach (array_keys($invalidItemCodes) as $invalidCode) {
                foreach ($itemSourceRows[$invalidCode] ?? [] as $sourceRow) {
                    $warnings[] = [
                        'row' => $sourceRow['row'],
                        'reason' => 'Semua baris kode SP ditahan karena data item dengan kode yang sama tidak konsisten',
                        'code' => $invalidCode,
                        'location' => $sourceRow['location'],
                        'blocking' => true,
                    ];
                }
            }

            $balances = array_filter($balances, fn (array $balance): bool => ! isset($invalidItemCodes[$balance['item_code']]));
            return [array_values($balances), $warnings, $sourceRows];
        } finally {
            $archive->close();
        }
    }

    /** @return array<int, string|null> */
    private function readRowValues(string $rowXml, array $sharedStrings): array
    {
        $row = new \DOMDocument();
        if (! $row->loadXML($rowXml, LIBXML_NONET)) {
            return [];
        }
        $values = array_fill(0, 17, null);
        foreach ($row->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 'c') as $cell) {
            $reference = $cell->getAttribute('r');
            if (! preg_match('/^([A-Z]+)/i', $reference, $match)) continue;
            $column = 0;
            foreach (str_split(strtoupper($match[1])) as $letter) $column = $column * 26 + ord($letter) - 64;
            $column--;
            if ($column < 0 || $column >= 17) continue;

            $type = $cell->getAttribute('t');
            if ($type === 'inlineStr') {
                $value = '';
                foreach ($cell->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 't') as $part) $value .= $part->textContent;
                $values[$column] = $value;
                continue;
            }
            $nodes = $cell->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 'v');
            if (! $nodes->length) continue;
            $value = $nodes->item(0)->textContent;
            $values[$column] = $type === 's' ? ($sharedStrings[(int) $value] ?? '') : $value;
        }
        return $values;
    }

    private function writeHeldRowsReport(array $warnings): string
    {
        $path = $this->option('report') ?: storage_path('app/import-reports/stock-opname-held-' . now()->format('Ymd-His') . '.csv');
        File::ensureDirectoryExists(dirname($path));
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open report path: {$path}");
        }

        try {
            fputcsv($handle, ['Source row', 'Code SP', 'Location', 'Reason', 'Blocks row only']);
            foreach ($warnings as $warning) {
                fputcsv($handle, [
                    $warning['row'],
                    $warning['code'],
                    $warning['location'],
                    $warning['reason'],
                    $warning['blocking'] ? 'yes' : 'no',
                ]);
            }
        } finally {
            fclose($handle);
        }

        return $path;
    }

    private function compatibleLegacyType(string $existingType, string $newType): bool
    {
        return ($existingType === 'tool' && in_array($newType, ['tools', 'machinery'], true))
            || $existingType === $newType;
    }
}
