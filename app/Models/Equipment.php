<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory;
    use RecordsActivity;

    protected $table = 'equipment';

    public const STATUSES = ['Working', 'Under Repair', 'Defective', 'Archived'];

    public const TYPES = ['Computer', 'Monitor', 'Keyboard', 'Mouse', 'Printer', 'Network', 'Projector', 'Other'];

    /** Reasons recorded when a unit is archived (taken out of the inventory). */
    public const DISPOSAL_REASONS = [
        'Unserviceable / condemned', 'Transferred to another office', 'Lost or stolen', 'Donated', 'Replaced (upgrade)', 'Other',
    ];

    protected $fillable = [
        'property_no', 'name', 'type', 'brand_model', 'serial_no', 'date_acquired', 'location', 'status',
        'lab_id', 'parent_id', 'accountable_person', 'acquisition_cost', 'supplier', 'warranty_until',
        'disposed_at', 'disposal_reason', 'disposal_reference', 'disposal_remarks',
    ];

    protected function casts(): array
    {
        return [
            'date_acquired' => 'date',
            'warranty_until' => 'date',
            'disposed_at' => 'date',
            'acquisition_cost' => 'decimal:2',
        ];
    }

    public function activityLabel(): string
    {
        return $this->property_no;
    }

    public function issueReports(): HasMany
    {
        return $this->hasMany(IssueReport::class);
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class);
    }

    public function preventiveSchedules(): HasMany
    {
        return $this->hasMany(PreventiveSchedule::class);
    }

    public function preventiveLogs(): HasMany
    {
        return $this->hasMany(PreventiveLog::class);
    }

    public function bookingStudents(): HasMany
    {
        return $this->hasMany(BookingStudent::class);
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    /** The workstation (system unit) this peripheral belongs to. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'parent_id');
    }

    /** Monitor, keyboard, mouse... grouped under this unit. */
    public function components(): HasMany
    {
        return $this->hasMany(Equipment::class, 'parent_id')->orderBy('property_no');
    }

    /** Not archived: may be chosen for new issue reports and maintenance tasks. */
    public function scopeSelectable(Builder $query): Builder
    {
        return $query->where('status', '!=', 'Archived');
    }

    /** Working computer units that may be assigned to a student in a booking. */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('status', 'Working')->where('type', 'Computer');
    }

    public function scopeInLab(Builder $query, ?int $labId): Builder
    {
        return Lab::constrain($query, $labId, 'equipment.lab_id');
    }

    /** Filters shared by the inventory list and its PDF/CSV export. */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $status = $f['status'] ?? 'active';
        $search = trim((string) ($f['q'] ?? ''));

        return $query
            ->when($status === 'active' || $status === '' || $status === null, fn ($q) => $q->where('status', '!=', 'Archived'))
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(! empty($f['type']), fn ($q) => $q->where('type', $f['type']))
            ->when(! empty($f['lab']), fn ($q) => $q->inLab((int) $f['lab']))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    foreach (['property_no', 'name', 'brand_model', 'serial_no', 'location', 'accountable_person'] as $col) {
                        $q->orWhere($col, 'like', "%{$search}%");
                    }
                });
            });
    }

    public function hasOpenIssue(): bool
    {
        return $this->issueReports()->where('status', '!=', 'Resolved')->exists();
    }

    public function warrantyActive(): ?bool
    {
        return $this->warranty_until ? $this->warranty_until->gte(today()) : null;
    }

    /** Base query for "who used this unit", newest time in first. */
    protected function usageQuery(): Builder
    {
        return BookingStudent::query()
            ->join('lab_bookings', 'lab_bookings.id', '=', 'booking_students.lab_booking_id')
            ->where('booking_students.equipment_id', $this->id)
            ->whereNotNull('lab_bookings.time_in')
            ->whereNull('lab_bookings.deleted_at')
            ->orderByDesc('lab_bookings.time_in')
            ->select(
                'booking_students.*',
                'lab_bookings.section',
                'lab_bookings.teacher_in_charge',
                'lab_bookings.booking_date',
                'lab_bookings.time_in',
                'lab_bookings.time_out'
            );
    }

    /** "Last used by": the most recent session in which a student was assigned this unit. */
    public function lastUse(): ?BookingStudent
    {
        return $this->usageQuery()->first();
    }

    public function usageHistory(int $limit = 20): Collection
    {
        return $this->usageQuery()->limit($limit)->get();
    }

    /**
     * Last use for many units at once (used by the issue-report form).
     *
     * @return array<int, BookingStudent> keyed by equipment_id
     */
    public static function lastUseMap(): array
    {
        return BookingStudent::query()
            ->join('lab_bookings', 'lab_bookings.id', '=', 'booking_students.lab_booking_id')
            ->whereNotNull('booking_students.equipment_id')
            ->whereNotNull('lab_bookings.time_in')
            ->whereNull('lab_bookings.deleted_at')
            ->orderByDesc('lab_bookings.time_in')
            ->select('booking_students.*', 'lab_bookings.section', 'lab_bookings.time_in', 'lab_bookings.time_out')
            ->get()
            ->unique('equipment_id')
            ->keyBy('equipment_id')
            ->all();
    }

    public static function statusBadge(string $status): string
    {
        return match ($status) {
            'Working' => 'success',
            'Under Repair' => 'warning',
            'Defective' => 'danger',
            default => 'secondary',
        };
    }
}
