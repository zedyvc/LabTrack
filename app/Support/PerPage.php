<?php

namespace App\Support;

use Illuminate\Http\Request;

/** "Rows per page" for every table: the viewer picks one of OPTIONS with ?per_page=…; anything else uses the default. */
class PerPage
{
    public const OPTIONS = [10, 25, 50, 100];

    public const DEFAULT = 10;

    public static function from(Request $request): int
    {
        $n = (int) $request->query('per_page');

        return in_array($n, self::OPTIONS, true) ? $n : self::DEFAULT;
    }
}
