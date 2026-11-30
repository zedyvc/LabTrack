<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class LabBooking extends Model
{
    use RecordsActivity, SoftDeletes;

    public const STATUSES = ['Requested', 'Booked', 'In Use', 'Completed', 'Cancelled', 'No-show', 'Declined'];

    /** Statuses that still occupy their time slot. */
    public const ACTIVE_STATUSES = ['Booked', 'In Use', 'Completed'];

    /** Statuses that never block a slot. */
    public const FREE_STATUSES = ['Requested', 'Cancelled', 'No-show', 'Declined'];

    protected $fillable = [
        'lab_id', 'recorded_by', 'section', 'teacher_in_charge', 'purpose', 'booking_date', 'start_time', 'end_time',
        'number_of_students', 'time_in', 'time_out', 'status', 'overstay_minutes', 'remarks',
        'series_id', 'requested_by', 'decided_by', 'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'number_of_students' => 'integer',
            'overstay_minutes' => 'integer',
        ];
    }

    public function activityLabel(): string
    {
        return $this->section.' on '.$this->booking_date?->format('M j, Y').' '.$this->start_time.'–'.$this->end_time;
    }

    public function students(): HasMany
    {
        return $this->hasMany(BookingStudent::class)->orderBy('id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    /** The lab name, falling back to the default lab for older records. */
    public function labName(): string
    {
        return $this->lab?->name ?? Lab::default()?->name ?? config('labtrack.lab_name');
    }

    public function scopeInLab(Builder $query, ?int $labId): Builder
    {
        return Lab::constrain($query, $labId);
    }

    /** Bookings in the same lab on the given date whose scheduled time overlaps [start, end). */
    public function scopeOverlapping(Builder $query, string $date, string $start, string $end, ?int $ignoreId = null, ?int $labId = null): Builder
    {
        return $query->whereDate('booking_date', $date)
            ->whereNotIn('status', self::FREE_STATUSES)
            ->inLab($labId ?? Lab::default()?->id)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }

    /**
     * In Use bookings whose scheduled end has already passed.
     * Portable SQL: works on SQLite, MySQL/MariaDB and PostgreSQL.
     */
    public function scopeOverstaying(Builder $query): Builder
    {
        $now = now();

        return $query->where('status', 'In Use')
            ->where(fn ($q) => $q->whereDate('booking_date', '<', $now->toDateString())
                ->orWhere(fn ($q) => $q->whereDate('booking_date', $now->toDateString())->where('end_time', '<', $now->format('H:i'))));
    }

    public function scopeOnDate(Builder $query, $date): Builder
    {
        return $query->whereDate('booking_date', $date);
    }

    /** Filters shared by the booking list and its PDF/CSV export. */
    public function scopeFilter(Builder $query, array $f, bool $canSeeNames = true): Builder
    {
        $status = $f['status'] ?? null;
        $search = trim((string) ($f['q'] ?? ''));
        $section = trim((string) ($f['section'] ?? ''));

        return $query
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('booking_date', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('booking_date', '<=', $f['to']))
            ->when(empty($f['from']) && empty($f['to']) && ! empty($f['date']) && $f['date'] !== 'all',
                fn ($q) => $q->onDate($f['date']))
            ->when(! empty($f['lab']), fn ($q) => $q->inLab((int) $f['lab']))
            ->when($status === 'overstay', fn ($q) => $q->overstaying())
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($section !== '', fn ($q) => $q->where('section', 'like', "%{$section}%"))
            ->when($search !== '', function ($q) use ($search, $canSeeNames) {
                $q->where(function ($q) use ($search, $canSeeNames) {
                    $q->where('section', 'like', "%{$search}%")
                        ->orWhere('teacher_in_charge', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%");
                    if ($canSeeNames) {
                        $q->orWhereHas('students', fn ($s) => $s->where('student_name', 'like', "%{$search}%"));
                    }
                });
            });
    }

    public function scheduledStart(): Carbon
    {
        return $this->booking_date->copy()->setTimeFromTimeString($this->start_time);
    }

    public function scheduledEnd(): Carbon
    {
        return $this->booking_date->copy()->setTimeFromTimeString($this->end_time);
    }

    public function isOverstaying(): bool
    {
        return $this->status === 'In Use' && now()->greaterThan($this->scheduledEnd());
    }

    /** Minutes past the scheduled end right now (0 if not overstaying). */
    public function currentOverstayMinutes(): int
    {
        return $this->isOverstaying() ? (int) floor($this->scheduledEnd()->diffInMinutes(now())) : 0;
    }

    public function scheduleLabel(): string
    {
        return Carbon::createFromFormat('H:i', $this->start_time)->format('g:i A')
            .' – '.Carbon::createFromFormat('H:i', $this->end_time)->format('g:i A');
    }

    /** Actual minutes spent in the lab (time in to time out, or to now if still in use). */
    public function durationMinutes(): ?int
    {
        if (! $this->time_in) {
            return null;
        }

        return (int) floor($this->time_in->diffInMinutes($this->time_out ?? now()));
    }

    public function isPartOfSeries(): bool
    {
        return (bool) $this->series_id;
    }

    public static function statusBadge(string $status): string
    {
        return match ($status) {
            'Requested' => 'accent',
            'Booked' => 'primary',
            'In Use' => 'warning',
            'Completed' => 'success',
            'Cancelled', 'Declined' => 'secondary',
            'No-show' => 'dark',
            default => 'secondary',
        };
    }
}
