<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\LabBooking;
use App\Models\MaintenanceTask;
use App\Models\PreventiveLog;
use Illuminate\Http\Request;

/** Analytics: problem units, repair time, lab utilization by section and teacher. */
class InsightsController extends Controller
{
    public const PERIODS = [30 => 'Last 30 days', 90 => 'Last 90 days', 180 => 'Last 6 months', 365 => 'Last 12 months'];

    public function __invoke(Request $request)
    {
        $days = (int) $request->query('days', 90);
        $days = array_key_exists($days, self::PERIODS) ? $days : 90;
        $since = today()->subDays($days - 1);

        // Repair time: from the report date to the completion of the last task that resolved it.
        $resolved = IssueReport::with(['maintenanceTasks' => fn ($q) => $q->whereNotNull('completed_at')])
            ->where('status', 'Resolved')->whereDate('report_date', '>=', $since)->get()
            ->map(fn ($i) => ($done = $i->maintenanceTasks->max('completed_at')) ? max(0, $i->report_date->diffInDays($done)) : null)
            ->filter(fn ($d) => $d !== null);

        $issuesInPeriod = IssueReport::whereDate('report_date', '>=', $since);

        $topUnits = Equipment::query()
            ->withCount(['issueReports as issues_count' => fn ($q) => $q->whereDate('report_date', '>=', $since)])
            ->withCount(['maintenanceTasks as tasks_count' => fn ($q) => $q->whereDate('created_at', '>=', $since)])
            ->whereHas('issueReports', fn ($q) => $q->whereDate('report_date', '>=', $since))
            ->orderByDesc('issues_count')->orderByDesc('tasks_count')->orderBy('property_no')
            ->limit(8)->get();

        $sessions = LabBooking::whereNotNull('time_in')->whereDate('booking_date', '>=', $since)->get();
        $hours = fn ($group) => round($group->sum(fn ($b) => $b->durationMinutes() ?? 0) / 60, 1);

        $bySection = $sessions->groupBy('section')
            ->map(fn ($g, $name) => ['label' => $name, 'hours' => $hours($g), 'sessions' => $g->count(), 'students' => (int) $g->sum('number_of_students')])
            ->sortByDesc('hours')->values()->take(10);
        $byTeacher = $sessions->groupBy('teacher_in_charge')
            ->map(fn ($g, $name) => ['label' => $name, 'hours' => $hours($g), 'sessions' => $g->count()])
            ->sortByDesc('hours')->values()->take(10);

        // Issues reported per month (up to 12 months).
        $months = collect(range(min(11, intdiv($days, 30)), 0))->map(function ($ago) {
            $start = today()->startOfMonth()->subMonthsNoOverflow($ago);

            return [
                'label' => $start->format('M Y'),
                'issues' => IssueReport::whereBetween('report_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->count(),
                'repairs' => MaintenanceTask::where('status', 'Completed')->whereBetween('completed_at', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])->count(),
            ];
        });

        $logs = PreventiveLog::whereDate('done_on', '>=', $since)->whereNotNull('due_on')->get();
        $onTime = $logs->filter(fn ($l) => $l->wasOnTime())->count();

        $kpis = [
            'issues' => (clone $issuesInPeriod)->count(),
            'open_issues' => IssueReport::where('status', '!=', 'Resolved')->count(),
            'avg_repair_days' => $resolved->count() ? round($resolved->avg(), 1) : null,
            'repairs' => MaintenanceTask::where('status', 'Completed')->whereDate('completed_at', '>=', $since)->count(),
            'repair_cost' => (float) MaintenanceTask::whereDate('completed_at', '>=', $since)->sum('cost'),
            'sessions' => $sessions->count(),
            'lab_hours' => $hours($sessions),
            'students' => (int) $sessions->sum('number_of_students'),
            'preventive_done' => $logs->count(),
            'preventive_on_time' => $logs->count() ? round($onTime / $logs->count() * 100) : null,
            'overdue_tasks' => MaintenanceTask::overdue()->count(),
        ];

        return view('insights.index', compact('days', 'kpis', 'topUnits', 'bySection', 'byTeacher', 'months') + ['periods' => self::PERIODS]);
    }
}
