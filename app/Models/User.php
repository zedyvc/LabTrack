<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, RecordsActivity;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'reporter_type', 'is_active', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** Never written to the activity log. */
    protected array $activityHidden = ['password', 'remember_token', 'dashboard_prefs'];

    /** @var array<string, RolePermission>|null */
    protected ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'dashboard_prefs' => 'array',
        ];
    }

    public function activityLabel(): string
    {
        return $this->name.' ('.$this->username.')';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCustodian(): bool
    {
        return $this->role === 'custodian';
    }

    public function isReporter(): bool
    {
        return $this->role === 'reporter';
    }

    public function isTeacher(): bool
    {
        return $this->isReporter() && $this->reporter_type === 'teacher';
    }

    /** Class lists: staff who record bookings manage them all; teachers see them all and manage their own. */
    public function canViewClassLists(): bool
    {
        return $this->canDo('bookings', 'create') || $this->isTeacher();
    }

    /** Teachers may make class lists too (and then edit only their own: see Section::canBeEditedBy). */
    public function canCreateClassLists(): bool
    {
        return $this->canViewClassLists();
    }

    /** Admin/custodian: staff who manage the laboratory. */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'custodian'], true);
    }

    /**
     * Teachers (and any role that can see the schedule but not record bookings)
     * may send a booking request for the custodian to approve.
     */
    public function canRequestBooking(): bool
    {
        if (! $this->canDo('bookings', 'view') || $this->canDo('bookings', 'create')) {
            return false;
        }

        return ! $this->isReporter() || $this->isTeacher();
    }

    public function getRoleLabelAttribute(): string
    {
        $label = Permissions::ROLES[$this->role] ?? ucfirst($this->role);

        return $this->isReporter() && $this->reporter_type
            ? $label.' ('.ucfirst($this->reporter_type).')'
            : $label;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /**
     * Role-based permission check. The Administrator always has full access
     * so that the system can never be locked out.
     */
    public function canDo(string $module, string $action = 'view'): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->permissionCache === null) {
            $this->permissionCache = RolePermission::where('role', $this->role)
                ->get()->keyBy('module')->all();
        }

        $perm = $this->permissionCache[$module] ?? null;

        return (bool) ($perm?->{'can_'.$action} ?? false);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('role', ['admin', 'custodian']);
    }

    public function issueReports(): HasMany
    {
        return $this->hasMany(IssueReport::class, 'reporter_id');
    }
}
