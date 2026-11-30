<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One completed preventive task (cleaning, update, inspection...). */
class PreventiveLog extends Model
{
    protected $fillable = ['preventive_schedule_id', 'equipment_id', 'task_type', 'due_on', 'done_on', 'done_by', 'notes'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_on' => 'date'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PreventiveSchedule::class, 'preventive_schedule_id')->withTrashed();
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }

    public function wasOnTime(): ?bool
    {
        return $this->due_on ? $this->done_on->lte($this->due_on) : null;
    }

    public function scopeFilter(Builder $query, array $f): Builder
    {
        $search = trim((string) ($f['q'] ?? ''));

        return $query
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('task_type', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhereHas('equipment', fn ($e) => $e->where('property_no', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))))
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('done_on', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('done_on', '<=', $f['to']));
    }
}
