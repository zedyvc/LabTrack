<?php

namespace App\Services;

use App\Imports\EquipmentSheetImport;
use App\Models\Equipment;
use App\Models\Lab;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Parses and validates an uploaded inventory spreadsheet row by row,
 * then imports only the valid rows.
 */
class EquipmentImportService
{
    public const MAX_ROWS = 2000;

    /** Header aliases accepted in the spreadsheet => database column. */
    private const HEADER_ALIASES = [
        'property_no' => ['property_no', 'property_number', 'property', 'prop_no', 'property_no_'],
        'name' => ['name', 'equipment_name', 'equipment', 'item', 'description'],
        'type' => ['type', 'equipment_type', 'category'],
        'brand_model' => ['brand_model', 'brandmodel', 'brand', 'model'],
        'serial_no' => ['serial_no', 'serial_number', 'serial', 'sn'],
        'date_acquired' => ['date_acquired', 'acquired', 'date_received', 'acquisition_date'],
        'location' => ['location', 'station', 'room'],
        'status' => ['status', 'condition'],
        'accountable_person' => ['accountable_person', 'accountable', 'end_user', 'custodian'],
        'acquisition_cost' => ['acquisition_cost', 'cost', 'unit_cost', 'amount', 'price'],
        'supplier' => ['supplier', 'vendor'],
        'warranty_until' => ['warranty_until', 'warranty', 'warranty_end', 'warranty_expiry'],
    ];

    private const TYPE_SYNONYMS = [
        'computer' => 'Computer', 'pc' => 'Computer', 'desktop' => 'Computer', 'desktop pc' => 'Computer',
        'system unit' => 'Computer', 'cpu' => 'Computer', 'laptop' => 'Computer', 'all-in-one' => 'Computer',
        'monitor' => 'Monitor', 'lcd' => 'Monitor', 'led monitor' => 'Monitor',
        'keyboard' => 'Keyboard', 'mouse' => 'Mouse', 'printer' => 'Printer',
        'network' => 'Network', 'router' => 'Network', 'switch' => 'Network', 'hub' => 'Network', 'access point' => 'Network',
        'projector' => 'Projector', 'other' => 'Other', 'others' => 'Other',
    ];

    /**
     * @return array{rows: array<int, array>, valid: int, invalid: int}
     */
    public function parse(UploadedFile $file): array
    {
        $format = strtolower($file->getClientOriginalExtension()) === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;
        $sheets = Excel::toArray(new EquipmentSheetImport, $file, null, $format);
        $raw = $sheets[0] ?? [];

        if (count($raw) > self::MAX_ROWS) {
            throw new \RuntimeException('The file has more than '.self::MAX_ROWS.' rows. Please split it into smaller files.');
        }

        $existing = Equipment::pluck('property_no')->map(fn ($p) => strtoupper($p))->flip();
        $seen = [];
        $rows = [];

        foreach ($raw as $index => $line) {
            $data = $this->mapRow($line);

            // Skip completely empty lines.
            if (collect($data)->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
                continue;
            }

            $rowNumber = $index + 2; // + heading row, 1-based
            [$clean, $errors, $notes] = $this->validateRow($data, $existing, $seen);

            if (! empty($clean['property_no']) && empty($errors)) {
                $seen[$clean['property_no']] = $rowNumber;
            }

            $rows[] = [
                'row' => $rowNumber,
                'data' => $clean,
                'errors' => $errors,
                'notes' => $notes,
            ];
        }

        $invalid = collect($rows)->filter(fn ($r) => $r['errors'])->count();

        return ['rows' => $rows, 'valid' => count($rows) - $invalid, 'invalid' => $invalid];
    }

    /**
     * Saves the valid rows. Property numbers are re-checked at save time.
     *
     * @return array{imported: int, skipped: array<int, array>}
     */
    public function import(array $rows): array
    {
        $imported = 0;
        $skipped = [];

        DB::transaction(function () use ($rows, &$imported, &$skipped) {
            foreach ($rows as $row) {
                if ($row['errors']) {
                    $skipped[] = ['row' => $row['row'], 'property_no' => $row['data']['property_no'] ?? '', 'reason' => implode('; ', $row['errors'])];

                    continue;
                }
                if (Equipment::where('property_no', $row['data']['property_no'])->exists()) {
                    $skipped[] = ['row' => $row['row'], 'property_no' => $row['data']['property_no'], 'reason' => 'Duplicate property no. (already in inventory)'];

                    continue;
                }
                Equipment::create($row['data'] + ['lab_id' => Lab::default()?->id]);
                $imported++;
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function mapRow(array $line): array
    {
        $out = [];
        foreach (self::HEADER_ALIASES as $column => $aliases) {
            $out[$column] = null;
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $line) && $line[$alias] !== null && $line[$alias] !== '') {
                    $out[$column] = is_string($line[$alias]) ? trim($line[$alias]) : $line[$alias];
                    break;
                }
            }
        }

        return $out;
    }

    private function validateRow(array $d, $existing, array $seen): array
    {
        $errors = [];
        $notes = [];

        $propertyNo = strtoupper(trim((string) $d['property_no']));
        $name = trim((string) $d['name']);

        if ($propertyNo === '') {
            $errors[] = 'Property no. required';
        } elseif (mb_strlen($propertyNo) > 50) {
            $errors[] = 'Property no. too long';
        } elseif (isset($existing[$propertyNo])) {
            $errors[] = 'Duplicate property no. (already in inventory)';
        } elseif (isset($seen[$propertyNo])) {
            $errors[] = 'Duplicate property no. (same as row '.$seen[$propertyNo].')';
        }

        if ($name === '') {
            $errors[] = 'Name required';
        } elseif (mb_strlen($name) > 100) {
            $errors[] = 'Name too long';
        }

        // Type
        $typeRaw = trim((string) $d['type']);
        $type = self::TYPE_SYNONYMS[mb_strtolower($typeRaw)] ?? null;
        if ($typeRaw === '') {
            $type = 'Other';
            $notes[] = 'Type empty, set to Other';
        } elseif (! $type) {
            $type = 'Other';
            $notes[] = "Type \"{$typeRaw}\" set to Other";
        }

        // Status
        $statusRaw = trim((string) $d['status']);
        $status = null;
        if ($statusRaw === '') {
            $status = 'Working';
            $notes[] = 'Status empty, set to Working';
        } else {
            foreach (Equipment::STATUSES as $s) {
                if (strcasecmp($s, $statusRaw) === 0 || strcasecmp(str_replace(' ', '', $s), str_replace([' ', '-', '_'], '', $statusRaw)) === 0) {
                    $status = $s;
                }
            }
            if (! $status) {
                $errors[] = "Invalid status \"{$statusRaw}\"";
            }
        }

        // Date acquired
        $date = null;
        if ($d['date_acquired'] !== null && $d['date_acquired'] !== '') {
            $date = $this->parseDate($d['date_acquired']);
            if (! $date) {
                $errors[] = 'Invalid date "'.$d['date_acquired'].'"';
            } elseif ($date->isFuture()) {
                $errors[] = 'Date acquired is in the future';
            }
        }

        // Optional property-office columns
        $cost = null;
        if ($d['acquisition_cost'] !== null && $d['acquisition_cost'] !== '') {
            $rawCost = str_replace([',', '₱', 'PHP', 'Php', ' '], '', (string) $d['acquisition_cost']);
            if (is_numeric($rawCost) && (float) $rawCost >= 0) {
                $cost = round((float) $rawCost, 2);
            } else {
                $errors[] = 'Invalid cost "'.$d['acquisition_cost'].'"';
            }
        }
        $warranty = null;
        if ($d['warranty_until'] !== null && $d['warranty_until'] !== '') {
            $warranty = $this->parseDate($d['warranty_until']);
            if (! $warranty) {
                $errors[] = 'Invalid warranty date "'.$d['warranty_until'].'"';
            }
        }

        $clean = [
            'property_no' => $propertyNo,
            'name' => $name,
            'type' => $type,
            'brand_model' => $this->limit($d['brand_model']),
            'serial_no' => $this->limit($d['serial_no']),
            'date_acquired' => $date?->format('Y-m-d'),
            'location' => $this->limit($d['location']),
            'status' => $status ?? $statusRaw,
            'accountable_person' => $this->limit($d['accountable_person']),
            'acquisition_cost' => $cost,
            'supplier' => $this->limit($d['supplier']),
            'warranty_until' => $warranty?->format('Y-m-d'),
        ];

        return [$clean, $errors, $notes];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (is_numeric($value)) {
            // Excel serial date (only a sensible range: 1950–2100)
            $serial = (float) $value;
            if ($serial < 18264 || $serial > 73051) {
                return null;
            }

            return Carbon::instance(ExcelDate::excelToDateTimeObject($serial))->startOfDay();
        }

        $value = trim((string) $value);
        foreach (['Y-m-d', 'm/d/Y', 'n/j/Y', 'm-d-Y', 'Y/m/d', 'M j, Y', 'F j, Y', 'M d, Y', 'F d, Y', 'Y-m-d H:i:s'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date->startOfDay();
                }
            } catch (\Throwable) {
                // try the next format
            }
        }

        return null;
    }

    private function limit(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 100);
    }
}
