<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class PreventiveSchedule extends Model
{
    use RecordsActivity, SoftDeletes;

    public const TASK_TYPES = ['Cleaning', 'Software Update', 'Inspection', 'Antivirus Scan', 'Hardware Check'];

    /** Days before next_due when a schedule is shown as "due soon". */
    public const DUE_SOON_DAYS = 3;

    protected $fillable = ['equipment_id', 'task_type', 'frequency_days', 'last_done', 'next_due'];

    protected function casts(): array
    {
        return ['last_done' => 'date', 'next_due' => 'date', 'frequency_days' => 'integer'];
    }

    public function activityLabel(): string
    {
        return $this->task_type.' for '.($this->equipment?->property_no ?? '#'.$this->equipment_id);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PreventiveLog::class)->orderByDesc('done_on');
    }

    /** Due today or overdue. */
    public function scopeDue(Builder $query): Builder
    {
        return $query->whereDate('next_due', '<=', today());
    }

    public function scopeDueSoon(Builder $query): Builder
    {
        return $query->whereDate('next_due', '<=', today()->addDays(self::DUE_SOON_DAYS));
    }

    public function scopeOnActiveEquipment(Builder $query): Builder
    {
        return $query->whereHas('equipment', fn ($q) => $q->where('status', '!=', 'Archived'));
    }

    /** Filters shared by the schedule list and its PDF/CSV export. */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $filter = $f['filter'] ?? 'all';
        $search = trim((string) ($f['q'] ?? ''));

        return $query->onActiveEquipment()
            ->when($filter === 'due', fn ($q) => $q->due())
            ->when($filter === 'soon', fn ($q) => $q->dueSoon())
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('task_type', 'like', "%{$search}%")
                        ->orWhereHas('equipment', fn ($e) => $e->where('property_no', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            });
    }

    public function dueState(): string
    {
        $days = today()->diffInDays($this->next_due, false);

        return match (true) {
            $days < 0 => 'overdue',
            $days == 0 => 'today',
            $days <= self::DUE_SOON_DAYS => 'soon',
            default => 'ok',
        };
    }

    /** Records the completion in the log and moves the next due date forward. */
    public function markDone(?\DateTimeInterface $on = null, ?int $userId = null, ?string $notes = null): PreventiveLog
    {
        $done = $on ? Carbon::instance($on)->startOfDay() : today();

        $log = $this->logs()->create([
            'equipment_id' => $this->equipment_id,
            'task_type' => $this->task_type,
            'due_on' => $this->next_due,
            'done_on' => $done,
            'done_by' => $userId ?? auth()->id(),
            'notes' => $notes,
        ]);

        $this->update([
            'last_done' => $done,
            'next_due' => $done->copy()->addDays($this->frequency_days),
        ]);

        return $log;
    }
}
