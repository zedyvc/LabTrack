<?php

namespace App\Support;

use App\Models\User;

/**
 * Dashboard widgets: which ones a user may see, the default layout for their
 * role, and their saved layout (users.dashboard_prefs = {"order": [], "hidden": []}).
 */
class Dashboard
{
    /** key => [label, zone, icon, description] — zone: top (full width), main (2/3) or side (1/3). */
    public const WIDGETS = [
        'kpis' => ['Key numbers', 'top', 'bi-speedometer2', 'Working PCs, things that need you, lab status, and bookings today'],
        'my_bookings' => ['My bookings', 'main', 'bi-calendar-check', 'Your upcoming lab bookings and requests'],
        'schedule' => ["Today's schedule", 'main', 'bi-calendar2-week', 'Who is using the laboratory today'],
        'usage_chart' => ['Lab usage', 'main', 'bi-bar-chart', 'Students per day for the last 7 days'],
        'report_cta' => ['Report a problem', 'side', 'bi-exclamation-triangle', 'A shortcut for reporting broken equipment'],
        'attention' => ['Needs attention', 'side', 'bi-bell', 'Reports, tasks, and reminders waiting for you'],
        'recent_issues' => ['Recent issue reports', 'side', 'bi-inbox', 'The latest problem reports'],
        'equipment_health' => ['Equipment health', 'main', 'bi-heart-pulse', 'Working, under repair, and defective units'],
    ];

    /** Role defaults: [order, hidden]. "Technician" = Laboratory Custodian (staff). */
    private const DEFAULTS = [
        'staff' => [['kpis', 'schedule', 'usage_chart', 'attention', 'recent_issues', 'equipment_health'], []],
        'teacher' => [['my_bookings', 'schedule', 'report_cta', 'recent_issues', 'kpis'], ['kpis']],
        'student' => [['report_cta', 'recent_issues', 'schedule', 'kpis'], ['schedule', 'kpis']],
    ];

    public static function audience(User $user): string
    {
        return $user->isStaff() ? 'staff' : ($user->isTeacher() ? 'teacher' : 'student');
    }

    /** Widget keys this user is allowed to place on the dashboard. */
    public static function available(User $user): array
    {
        $allowed = [
            'kpis' => true,
            'my_bookings' => ! $user->isStaff() && $user->canDo('bookings', 'view'),
            'schedule' => $user->canDo('bookings', 'view'),
            'usage_chart' => $user->isStaff() && $user->canDo('bookings', 'view'),
            'report_cta' => ! $user->isStaff() && $user->canDo('issues', 'create'),
            'attention' => $user->isStaff(),
            'recent_issues' => $user->canDo('issues', 'view'),
            'equipment_health' => $user->canDo('equipment', 'view'),
        ];

        return array_keys(array_filter($allowed));
    }

    public static function defaults(User $user): array
    {
        $available = self::available($user);
        [$order, $hidden] = self::DEFAULTS[self::audience($user)];
        $order = array_values(array_intersect($order, $available));
        // Widgets allowed for this user but not in the role default go last, hidden.
        $extra = array_values(array_diff($available, $order));

        return [
            'order' => array_merge($order, $extra),
            'hidden' => array_values(array_intersect(array_merge($hidden, $extra), $available)),
        ];
    }

    /** Saved layout merged with the defaults (unknown or no-longer-allowed keys are dropped). */
    public static function layout(User $user): array
    {
        $defaults = self::defaults($user);
        $prefs = is_array($user->dashboard_prefs) ? $user->dashboard_prefs : null;
        if (! $prefs) {
            return $defaults;
        }

        $available = self::available($user);
        $order = array_values(array_unique(array_intersect((array) ($prefs['order'] ?? []), $available)));
        foreach ($defaults['order'] as $key) {
            if (! in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
        $hidden = array_key_exists('hidden', $prefs)
            ? array_values(array_unique(array_intersect((array) $prefs['hidden'], $available)))
            : $defaults['hidden'];

        return ['order' => $order, 'hidden' => $hidden];
    }

    /** The layout as rows for the view: zone => [key, ...] in order. */
    public static function zones(array $layout): array
    {
        $zones = ['top' => [], 'main' => [], 'side' => []];
        foreach ($layout['order'] as $key) {
            $zones[self::WIDGETS[$key][1]][] = $key;
        }

        return $zones;
    }

    public static function label(string $key, User $user): string
    {
        if ($key === 'recent_issues' && $user->isReporter()) {
            return 'My recent reports';
        }

        return self::WIDGETS[$key][0];
    }
}
