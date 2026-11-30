<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Writes created / updated / deleted / restored entries to the activity log.
 * A model may define activityLabel() for a readable name, and $activityHidden
 * for fields that must never be logged (passwords, tokens).
 */
trait RecordsActivity
{
    public static function bootRecordsActivity(): void
    {
        static::created(fn (Model $m) => $m->logActivity('created'));

        static::updated(function (Model $m) {
            $changes = $m->activityChanges();
            if ($changes) {
                $m->logActivity('updated', ['changes' => $changes]);
            }
        });

        static::deleted(function (Model $m) {
            $soft = in_array(SoftDeletes::class, class_uses_recursive($m), true) && ! $m->isForceDeleting();
            $m->logActivity($soft ? 'deleted' : 'force-deleted');
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(fn (Model $m) => $m->logActivity('restored'));
        }
    }

    public function activityLabel(): string
    {
        return class_basename($this).' #'.$this->getKey();
    }

    protected function activityChanges(): array
    {
        $ignore = array_merge(['updated_at', 'created_at', 'deleted_at', 'remember_token', 'password'], $this->activityHidden ?? []);
        $out = [];
        foreach ($this->getChanges() as $field => $new) {
            if (in_array($field, $ignore, true)) {
                continue;
            }
            $old = $this->getOriginal($field);
            $out[$field] = [$this->activityValue($old), $this->activityValue($new)];
            if ($out[$field][0] === $out[$field][1]) {
                unset($out[$field]);
            }
        }

        return $out;
    }

    private function activityValue(mixed $v): mixed
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format($v->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i');
        }
        if (is_bool($v)) {
            return $v ? 'Yes' : 'No';
        }

        return is_scalar($v) || $v === null ? (is_string($v) ? mb_substr($v, 0, 120) : $v) : json_encode($v);
    }

    protected function logActivity(string $event, array $properties = []): void
    {
        $verb = ['created' => 'added', 'updated' => 'updated', 'deleted' => 'moved to the recycle bin', 'force-deleted' => 'permanently deleted', 'restored' => 'restored'][$event] ?? $event;
        $type = ActivityLog::SUBJECTS[class_basename($this)] ?? class_basename($this);

        ActivityLog::record($event, "{$type} {$this->activityLabel()} {$verb}", $this, $properties);
    }
}
