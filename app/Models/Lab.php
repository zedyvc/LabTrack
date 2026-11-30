<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A computer laboratory. The first lab (lowest id) is the default: equipment
 * and bookings without a lab belong to it.
 */
class Lab extends Model
{
    use RecordsActivity;

    protected $fillable = ['name', 'room', 'capacity', 'is_active'];

    private const DEFAULT_KEY = 'labtrack.default-lab';

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(LabBooking::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Cached for the current request only (kept in the container, so it never goes stale between requests). */
    public static function default(): ?Lab
    {
        $app = app();
        if (! $app->bound(self::DEFAULT_KEY)) {
            $lab = static::orderBy('id')->first();
            if (! $lab) {
                return null;
            }
            $app->instance(self::DEFAULT_KEY, $lab);
        }

        return $app->make(self::DEFAULT_KEY);
    }

    public static function forgetDefault(): void
    {
        app()->forgetInstance(self::DEFAULT_KEY);
    }

    public function isDefault(): bool
    {
        return static::default()?->id === $this->id;
    }

    /** True when the school has more than one active laboratory (to show lab pickers). */
    public static function multiple(): bool
    {
        return static::active()->count() > 1;
    }

    /** Resolve a lab id (or null) to a lab, falling back to the default lab. */
    public static function resolve(mixed $id): ?Lab
    {
        return ($id ? static::find($id) : null) ?? static::default();
    }

    /** Apply "belongs to this lab" to a query on a table with a lab_id column. */
    public static function constrain(Builder $query, ?int $labId, string $column = 'lab_id'): Builder
    {
        if (! $labId) {
            return $query;
        }

        return static::default()?->id === $labId
            ? $query->where(fn ($q) => $q->where($column, $labId)->orWhereNull($column))
            : $query->where($column, $labId);
    }

    public function activityLabel(): string
    {
        return $this->name;
    }
}
