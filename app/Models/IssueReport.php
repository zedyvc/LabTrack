<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IssueReport extends Model
{
    use RecordsActivity, SoftDeletes;

    public const STATUSES = ['Reported', 'In Progress', 'Resolved'];

    /** Short labels used in the wireframes. */
    public const LABELS = ['Reported' => 'New', 'In Progress' => 'In progress', 'Resolved' => 'Resolved'];

    public const PRIORITIES = ['Low', 'Normal', 'High', 'Urgent'];

    protected $fillable = [
        'equipment_id', 'reporter_id', 'submitted_by', 'report_date', 'description', 'priority', 'photo_path', 'status',
    ];

    protected $attributes = ['priority' => 'Normal'];

    protected function casts(): array
    {
        return ['report_date' => 'date'];
    }

    public function activityLabel(): string
    {
        return '#'.$this->id;
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(IssueComment::class)->orderBy('created_at');
    }

    /** Reporters may only see reports they made or submitted. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isReporter()) {
            $query->where(fn ($q) => $q->where('reporter_id', $user->id)->orWhere('submitted_by', $user->id));
        }

        return $query;
    }

    /** Filters shared by the issue list and its PDF/CSV export. */
    public function scopeFilter(Builder $query, array $f, User $user): Builder
    {
        $search = trim((string) ($f['q'] ?? ''));
        $status = $f['status'] ?? null;

        return $query->visibleTo($user)
            ->when(! empty($f['mine']), fn ($q) => $q->where(fn ($q) => $q->where('reporter_id', $user->id)->orWhere('submitted_by', $user->id)))
            ->when($status === 'open', fn ($q) => $q->where('status', '!=', 'Resolved'))
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(in_array($f['priority'] ?? null, self::PRIORITIES, true), fn ($q) => $q->where('priority', $f['priority']))
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('report_date', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('report_date', '<=', $f['to']))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhereHas('equipment', fn ($e) => $e->where('property_no', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                        ->orWhereHas('reporter', fn ($r) => $r->where('name', 'like', "%{$search}%"));
                });
            });
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->reporter_id === $user->id || $this->submitted_by === $user->id;
    }

    public function hasOpenTasks(): bool
    {
        return $this->maintenanceTasks()->where('status', '!=', 'Completed')->exists();
    }

    public static function statusBadge(string $status): string
    {
        return match ($status) {
            'Reported' => 'primary',
            'In Progress' => 'warning',
            'Resolved' => 'success',
            default => 'secondary',
        };
    }

    public static function priorityBadge(?string $priority): string
    {
        return match ($priority) {
            'Urgent' => 'danger',
            'High' => 'warning',
            'Low' => 'secondary',
            default => 'info',
        };
    }
}
