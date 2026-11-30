<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Downloadable template for bulk equipment import. */
class EquipmentTemplateExport implements FromArray, WithColumnWidths, WithHeadings
{
    public const HEADINGS = [
        'Property No', 'Name', 'Type', 'Brand Model', 'Serial No', 'Date Acquired', 'Location', 'Status',
        'Accountable Person', 'Acquisition Cost', 'Supplier', 'Warranty Until',
    ];

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function array(): array
    {
        return [
            ['PC-001', 'Dell Desktop', 'Computer', 'Dell OptiPlex 3080', 'DL3080-001', '2024-06-10', 'Station 1', 'Working', 'Jose Dela Cruz', '35000', 'ABC Computer Center', '2027-06-10'],
            ['MON-001', 'AOC Monitor', 'Monitor', 'AOC 22B1HS', 'AOC22-001', '2024-06-10', 'Station 1', 'Working', 'Jose Dela Cruz', '5500', 'ABC Computer Center', ''],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 14, 'B' => 22, 'C' => 12, 'D' => 22, 'E' => 16, 'F' => 15, 'G' => 16, 'H' => 14, 'I' => 20, 'J' => 16, 'K' => 22, 'L' => 15];
    }
}
