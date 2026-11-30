<?php

namespace App\Support;

use App\Models\RolePermission;

/**
 * Central list of modules, actions and the default role permissions
 * (Table 4 – Roles and permissions in the manuscript).
 */
class Permissions
{
    public const ROLES = [
        'admin' => 'Administrator',
        'custodian' => 'Laboratory Custodian',
        'reporter' => 'Reporter',
    ];

    public const MODULES = [
        'dashboard' => 'Dashboard',
        'equipment' => 'Equipment Inventory',
        'issues' => 'Issue Reports',
        'maintenance' => 'Maintenance Tasks',
        'preventive' => 'Preventive Schedule',
        'bookings' => 'Lab Booking',
        'reports' => 'Downloads (PDF/CSV) & Insights',
    ];

    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    /** Default matrix: module => [view, create, edit, delete] */
    public static function defaults(): array
    {
        $all = [1, 1, 1, 1];

        return [
            'admin' => array_fill_keys(array_keys(self::MODULES), $all),
            'custodian' => [
                'dashboard' => [1, 0, 0, 0],
                'equipment' => [1, 1, 1, 1],
                'issues' => [1, 1, 1, 1],
                'maintenance' => [1, 1, 1, 1],
                'preventive' => [1, 1, 1, 1],
                'bookings' => [1, 1, 1, 1],
                'reports' => [1, 0, 0, 0],
            ],
            'reporter' => [
                'dashboard' => [1, 0, 0, 0],
                'equipment' => [1, 0, 0, 0],
                'issues' => [1, 1, 0, 0],
                'maintenance' => [0, 0, 0, 0],
                'preventive' => [0, 0, 0, 0],
                'bookings' => [1, 0, 0, 0], // read-only schedule; teachers may send requests
                'reports' => [0, 0, 0, 0],
            ],
        ];
    }

    /** Insert any missing rows with their default values. */
    public static function seedDefaults(bool $overwrite = false): void
    {
        foreach (self::defaults() as $role => $modules) {
            foreach ($modules as $module => [$v, $c, $e, $d]) {
                $values = ['can_view' => $v, 'can_create' => $c, 'can_edit' => $e, 'can_delete' => $d];
                if ($overwrite) {
                    RolePermission::updateOrCreate(['role' => $role, 'module' => $module], $values);
                } else {
                    RolePermission::firstOrCreate(['role' => $role, 'module' => $module], $values);
                }
            }
        }
    }
}
