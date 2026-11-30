<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit trail: who did what, to which record, and when. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'event', 'subject_type', 'subject_id', 'description', 'properties', 'ip_address'];

    /** Human labels for the record types that are logged. */
    public const SUBJECTS = [
        'Equipment' => 'Equipment',
        'IssueReport' => 'Issue report',
        'IssueComment' => 'Issue comment',
        'MaintenanceTask' => 'Maintenance task',
        'PreventiveSchedule' => 'Preventive schedule',
        'LabBooking' => 'Lab booking',
        'LabClosure' => 'Lab closure',
        'Lab' => 'Laboratory',
        'Section' => 'Class list',
        'User' => 'User account',
        'RolePermission' => 'Role permission',
        'Auth' => 'Sign-in',
        'System' => 'System',
    ];

    private static bool $enabled = true;

    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function enabled(): bool
    {
        return self::$enabled;
    }

    /** Run a callback (e.g. a seeder) without writing log entries. */
    public static function withoutLogging(callable $callback): mixed
    {
        $previous = self::$enabled;
        self::$enabled = false;
        try {
            return $callback();
        } finally {
            self::$enabled = $previous;
        }
    }

    /** Write a log entry. $subject may be a model or a short type name such as "Auth". */
    public static function record(string $event, string $description, Model|string|null $subject = null, array $properties = [], ?int $userId = null): ?self
    {
        if (! self::$enabled) {
            return null;
        }

        $type = $subject instanceof Model ? class_basename($subject) : $subject;

        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'subject_type' => $type,
            'subject_id' => $subject instanceof Model ? $subject->getKey() : null,
            'description' => mb_substr($description, 0, 255),
            'properties' => $properties ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when(! empty($f['user']), fn ($q) => $q->where('user_id', $f['user']))
            ->when(! empty($f['subject']), fn ($q) => $q->where('subject_type', $f['subject']))
            ->when(! empty($f['event']), fn ($q) => $q->where('event', $f['event']))
            ->when(! empty($f['from']), fn ($q) => $q->whereDate('created_at', '>=', $f['from']))
            ->when(! empty($f['to']), fn ($q) => $q->whereDate('created_at', '<=', $f['to']))
            ->when(! empty($f['q']), fn ($q) => $q->where('description', 'like', '%'.$f['q'].'%'));
    }

    public function subjectLabel(): string
    {
        return self::SUBJECTS[$this->subject_type] ?? (string) $this->subject_type;
    }

    public static function eventBadge(string $event): string
    {
        return match ($event) {
            'created' => 'success',
            'updated' => 'primary',
            'deleted', 'force-deleted' => 'danger',
            'restored' => 'info',
            'login', 'logout' => 'secondary',
            default => 'warning',
        };
    }

    /** Readable "field: old → new" lines for an update entry. */
    public function changeLines(): array
    {
        $changes = $this->properties['changes'] ?? [];
        $lines = [];
        foreach ($changes as $field => [$old, $new]) {
            $label = ucfirst(str_replace('_', ' ', $field));
            $lines[] = $label.': '.($old === null || $old === '' ? '—' : $old).' → '.($new === null || $new === '' ? '—' : $new);
        }

        return $lines;
    }
}
