<?php

namespace App\Support;

use App\Models\Equipment;

/** Values used to pre-fill the Edit Equipment modal. */
class EquipmentForm
{
    public static function fill(Equipment $e): array
    {
        return $e->only(['property_no', 'name', 'type', 'brand_model', 'serial_no', 'location', 'status', 'lab_id', 'parent_id', 'accountable_person', 'supplier'])
            + [
                'date_acquired' => $e->date_acquired?->toDateString(),
                'warranty_until' => $e->warranty_until?->toDateString(),
                'acquisition_cost' => $e->acquisition_cost !== null ? (string) $e->acquisition_cost : '',
            ];
    }
}
