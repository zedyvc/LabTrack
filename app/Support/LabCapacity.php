<?php

namespace App\Support;

use App\Models\Equipment;
use App\Models\Lab;

/**
 * Maximum number of students per booking in a lab: the room capacity set for
 * that lab, or, when none is set, the number of Working computer units in it.
 */
class LabCapacity
{
    public static function setting(?int $labId = null): ?int
    {
        return Lab::resolve($labId)?->capacity;
    }

    public static function workingComputers(?int $labId = null): int
    {
        return Equipment::assignable()->inLab($labId ?? Lab::default()?->id)->count();
    }

    public static function current(?int $labId = null): int
    {
        return self::setting($labId) ?? self::workingComputers($labId);
    }
}
