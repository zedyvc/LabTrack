<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A class list: section, usual teacher, subject, and students with their usual PCs. Used to fill bookings. */
class Section extends Model
{
    use RecordsActivity;

    protected $fillable = ['name', 'teacher', 'subject', 'created_by'];

    public function students(): HasMany
    {
        return $this->hasMany(SectionStudent::class)->orderBy('name');
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Booking staff edit every class list; a teacher edits only the ones they made. */
    public function canBeEditedBy(User $user): bool
    {
        return $user->canDo('bookings', 'create') || ($user->isTeacher() && $this->created_by === $user->id);
    }

    public function activityLabel(): string
    {
        return $this->name;
    }

    /** name => ['teacher' => ..., 'students' => [['name' => ..., 'equipment_id' => ...], ...]] for the booking form. */
    public static function rosterMap(): array
    {
        return static::with('students')->orderBy('name')->get()
            ->mapWithKeys(fn ($s) => [$s->name => [
                'teacher' => $s->teacher,
                'subject' => $s->subject,
                'students' => $s->students->map(fn ($st) => ['name' => $st->name, 'equipment_id' => $st->equipment_id])->all(),
            ]])
            ->all();
    }
}
