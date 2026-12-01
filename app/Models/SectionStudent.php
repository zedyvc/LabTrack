<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student on a class list, with the computer unit they usually sit at (seat plan). */
class SectionStudent extends Model
{
    protected $fillable = ['section_id', 'name', 'equipment_id'];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
