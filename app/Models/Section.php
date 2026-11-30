<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A class list: section name, usual teacher and student names, used to fill bookings. */
class Section extends Model
{
    use RecordsActivity;

    protected $fillable = ['name', 'teacher'];

    public function students(): HasMany
    {
        return $this->hasMany(SectionStudent::class)->orderBy('name');
    }

    public function activityLabel(): string
    {
        return $this->name;
    }

    /** name => ['teacher' => ..., 'students' => [...]] for the booking form. */
    public static function rosterMap(): array
    {
        return static::with('students')->orderBy('name')->get()
            ->mapWithKeys(fn ($s) => [$s->name => ['teacher' => $s->teacher, 'students' => $s->students->pluck('name')->all()]])
            ->all();
    }
}
