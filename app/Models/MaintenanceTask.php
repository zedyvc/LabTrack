<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceTask extends Model
{
    use RecordsActivity, SoftDeletes;

    public const STATUSES = ['Pending', 'Scheduled', 'In Progress', 'Completed'];

    public const PRIORITIES = IssueReport::PRIORITIES;

    protected $fillable = [
        'equipment_id', 'issue_report_id', 'assigned_to', 'task', 'priority', 'scheduled_date', 'status',
        'actions_taken', 'completed_at', 'technician', 'parts_used', 'cost',
    ];

    protected $attributes = ['priority' => 'Normal'];

    protected function casts(): array
    {
        return ['scheduled_date' => 'date', 'completed_at' => 'date', 'cost' => 'decimal:2'];
    }

    public function activityLabel(): string
    {
        return '#'.$this->id.' ('.mb_substr((string) $this->task, 0, 40).')';
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function issueReport(): BelongsTo
    {
        return $this->belongsTo(IssueReport::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Scheduled date has passed and the task is not completed. */
    public function isOverdue(): bool
    {
        return $this->status !== 'Completed' && $this->scheduled_date && $this->scheduled_date->lt(today());
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', '!=', 'Completed')->whereNotNull('scheduled_date')->whereDate('scheduled_date', '<', today());
    }

    /** Filters shared by the task list and its PDF/CSV export. */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $search = trim((string) ($f['q'] ?? ''));
        $status = $f['status'] ?? null;

        return $query
            ->when($status === 'open', fn ($q) => $q->where('status', '!=', 'Completed'))
            ->when($status === 'overdue', fn ($q) => $q->overdue())
            ->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(in_array($f['priority'] ?? null, self::PRIORITIES, true), fn ($q) => $q->where('priority', $f['priority']))
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('scheduled_date', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('scheduled_date', '<=', $f['to']))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('task', 'like', "%{$search}%")
                        ->orWhere('actions_taken', 'like', "%{$search}%")
                        ->orWhere('technician', 'like', "%{$search}%")
                        ->orWhereHas('equipment', fn ($e) => $e->where('property_no', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            });
    }

    public static function statusBadge(string $status): string
    {
        return match ($status) {
            'Pending' => 'warning',
            'Scheduled' => 'info',
            'In Progress' => 'primary',
            'Completed' => 'success',
            default => 'secondary',
        };
    }
}
