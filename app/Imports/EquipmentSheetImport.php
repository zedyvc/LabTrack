<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the uploaded inventory sheet as an array keyed by heading
 * ("Property No." becomes "property_no"). Validation is done by
 * App\Services\EquipmentImportService so that the custodian sees a preview first.
 */
class EquipmentSheetImport implements WithHeadingRow {}
