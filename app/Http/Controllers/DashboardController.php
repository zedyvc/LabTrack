<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\LabBooking;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Support\Dashboard;
use Illuminate\Http\Request;

/**
 * Dashboard built around "what needs me right now": at most four key numbers,
 * then widgets the user can show, hide, and reorder (saved per user).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $available = Dashboard::available($user);
        $layout = Dashboard::layout($user);
        $has = fn (string $key) => in_array($key, $available, true);

        $data = [
            'user' => $user,
            'layout' => $layout,
            'zones' => Dashboard::zones($layout),
            'available' => $available,
        ];

        // Shared numbers
        $statusCounts = Equipment::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $health = [
            'Working' => (int) ($statusCounts['Working'] ?? 0),
            'Under Repair' => (int) ($statusCounts['Under Repair'] ?? 0),
            'Defective' => (int) ($statusCounts['Defective'] ?? 0),
        ];
        $data['health'] = $health + ['total' => array_sum($health), 'archived' => (int) ($statusCounts['Archived'] ?? 0)];
        $data['pcs'] = [
            'working' => Equipment::where('type', 'Computer')->where('status', 'Working')->count(),
            'total' => Equipment::where('type', 'Computer')->where('status', '!=', 'Archived')->count(),
        ];

        $todayBookings = LabBooking::onDate(today())->whereIn('status', LabBooking::ACTIVE_STATUSES)
            ->with('lab:id,name')->orderBy('start_time')->get();
        $data['todayBookings'] = $todayBookings;
        $data['inUse'] = LabBooking::where('status', 'In Use')->orderBy('start_time')->get();
        $data['overstaying'] = $user->canDo('bookings', 'edit') ? LabBooking::overstaying()->orderBy('end_time')->get() : collect();
        $data['nextBooking'] = $todayBookings->first(fn ($b) => $b->status === 'Booked');

        $openIssues = IssueReport::visibleTo($user)->where('status', '!=', 'Resolved')->count();
        $overdueTasks = $user->canDo('maintenance') ? MaintenanceTask::overdue()->count() : 0;
        $data['needsAttention'] = ['total' => $openIssues + $overdueTasks, 'issues' => $openIssues, 'overdue' => $overdueTasks];

        if ($has('attention')) {
            // Preventive reminders are one row; the first units due are named in its detail line.
            $due = $user->canDo('preventive')
                ? PreventiveSchedule::with('equipment')->onActiveEquipment()->dueSoon()->orderBy('next_due')->get()
                : collect();
            $dueText = $due->take(2)->map(function ($p) {
                $label = ['overdue' => 'Overdue', 'today' => 'Due today', 'soon' => 'Due '.$p->next_due->format('M j'), 'ok' => ''][$p->dueState()];

                return "{$p->equipment->property_no} {$p->task_type} · {$label}";
            })->join('; ').($due->count() > 2 ? '; +'.($due->count() - 2).' more' : '');

            $data['attention'] = collect([
                ['New reports to review', IssueReport::where('status', 'Reported')->count(), route('issues.index', ['status' => 'Reported']), 'bi-inbox', 'warning', null],
                ['Overdue maintenance', $overdueTasks, route('maintenance.index', ['status' => 'overdue']), 'bi-clock-history', 'danger', null],
                ['Maintenance to finish', MaintenanceTask::where('status', '!=', 'Completed')->count() - $overdueTasks, route('maintenance.index', ['status' => 'open']), 'bi-tools', null, null],
                ['Preventive maintenance reminders', $due->count(), route('preventive.index', ['filter' => 'soon']), 'bi-calendar-check', $due->contains(fn ($p) => $p->dueState() === 'overdue') ? 'warning' : null, $dueText],
                ['Booking requests to approve', $user->canDo('bookings', 'edit') ? LabBooking::where('status', 'Requested')->count() : 0, route('bookings.index', ['date' => 'all', 'status' => 'Requested']), 'bi-calendar-plus', 'warning', null],
                ['Units out of service', $health['Defective'], route('equipment.index', ['status' => 'Defective']), 'bi-x-octagon', null, null],
            ])->map(fn ($r) => array_combine(['label', 'count', 'url', 'icon', 'tone', 'detail'], $r))
                ->filter(fn ($r) => $r['count'] > 0)->values();
        }

        if ($has('recent_issues')) {
            $data['recentIssues'] = IssueReport::with(['equipment', 'reporter'])->visibleTo($user)->latest()->limit(5)->get();
        }

        if ($has('my_bookings')) {
            $data['myBookings'] = LabBooking::with('lab:id,name')
                ->where(fn ($q) => $q->where('requested_by', $user->id)->orWhere('teacher_in_charge', $user->name))
                ->where(fn ($q) => $q->where(fn ($q) => $q->whereDate('booking_date', '>=', today())->whereIn('status', ['Requested', 'Booked', 'In Use']))
                    ->orWhere(fn ($q) => $q->where('status', 'Declined')->whereDate('updated_at', '>=', today()->subDays(7))))
                ->orderBy('booking_date')->orderBy('start_time')->limit(6)->get();
        }

        if ($has('usage_chart')) {
            $data['usage'] = collect(range(6, 0))->map(function ($daysAgo) {
                $date = today()->subDays($daysAgo);
                $rows = LabBooking::onDate($date)->whereNotNull('time_in')->get(['number_of_students']);

                return ['label' => $date->format('D j'), 'sessions' => $rows->count(), 'students' => (int) $rows->sum('number_of_students')];
            });
        }

        return view('dashboard', $data);
    }
}
