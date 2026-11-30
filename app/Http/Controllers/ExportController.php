<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\MaintenanceTask;
use App\Models\PreventiveLog;
use App\Models\PreventiveSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PDF and CSV downloads for each list page. The export uses the same filters
 * as the page it was started from, plus an optional date range.
 */
class ExportController extends Controller
{
    public const TYPES = ['inventory', 'maintenance', 'issues', 'preventive', 'preventive-log', 'lab-usage', 'activity'];

    /** Report type => [title, module permission needed, landscape PDF?] */
    public const META = [
        'inventory' => ['Inventory Report', 'equipment', true],
        'maintenance' => ['Maintenance Report', 'maintenance', true],
        'issues' => ['Issues Report', 'issues', true],
        'preventive' => ['Preventive Maintenance Schedule', 'preventive', false],
        'preventive-log' => ['Preventive Maintenance Log', 'preventive', false],
        'lab-usage' => ['Lab Usage Report', 'bookings', true],
        'activity' => ['Activity Log', null, true],
    ];

    public function download(Request $request, string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $user = $request->user();
        [$title, $module, $landscape] = self::META[$type];

        abort_unless($type === 'activity' ? $user->isAdmin() : ($user->canDo('reports', 'view') && $user->canDo($module, 'view')), 403);

        $request->validate([
            'format' => ['nullable', 'in:pdf,csv'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $format = $request->input('format', 'pdf');
        $filters = $request->except(['format', 'page', '_token']);

        $data = $this->build($type, $filters, $request);
        $filename = str_replace('-', '_', $type).'_'.now()->format('Ymd_His');

        if ($format === 'csv') {
            return $this->csv($data['csv'], $filename.'.csv');
        }

        $view = [
            'type' => $type,
            'title' => $title,
            'rows' => $data['rows'],
            'summary' => $data['summary'],
            'showNames' => $data['showNames'] ?? true,
            'filterLines' => $this->filterLines($filters),
            'preparedBy' => $user,
            'generatedAt' => now(),
            'pdf' => true,
        ];

        return Pdf::loadView('reports.pdf', $view)
            ->setPaper('a4', $landscape ? 'landscape' : 'portrait')
            ->download($filename.'.pdf');
    }

    private function build(string $type, array $f, Request $request): array
    {
        return match ($type) {
            'inventory' => $this->inventory($f),
            'maintenance' => $this->maintenance($f),
            'issues' => $this->issues($f, $request),
            'preventive' => ($f['view'] ?? null) === 'log' ? $this->preventiveLog($f) : $this->preventive($f),
            'preventive-log' => $this->preventiveLog($f),
            'lab-usage' => $this->labUsage($f, $request),
            'activity' => $this->activity($f),
        };
    }

    private function inventory(array $f): array
    {
        $rows = Equipment::with(['lab', 'parent'])->filter($f + ['status' => 'active'])->orderBy('type')->orderBy('property_no')->get();

        return [
            'rows' => $rows,
            'summary' => $rows->countBy('status')->all() + ['Total value (₱)' => number_format((float) $rows->sum('acquisition_cost'), 2)],
            'csv' => $this->table(
                ['Property No', 'Name', 'Type', 'Brand / Model', 'Serial No', 'Date Acquired', 'Laboratory', 'Location', 'Workstation', 'Status',
                    'Accountable Person', 'Acquisition Cost', 'Supplier', 'Warranty Until', 'Disposal Date', 'Disposal Reason', 'Disposal Reference'],
                $rows->map(fn ($e) => [
                    $e->property_no, $e->name, $e->type, $e->brand_model, $e->serial_no, $e->date_acquired?->toDateString(),
                    $e->lab?->name, $e->location, $e->parent?->property_no, $e->status, $e->accountable_person, $e->acquisition_cost,
                    $e->supplier, $e->warranty_until?->toDateString(), $e->disposed_at?->toDateString(), $e->disposal_reason, $e->disposal_reference,
                ])
            ),
        ];
    }

    private function maintenance(array $f): array
    {
        $rows = MaintenanceTask::with(['equipment', 'assignee'])->filter($f)->orderBy('scheduled_date')->get();

        return [
            'rows' => $rows,
            'summary' => $rows->countBy('status')->all() + [
                'Overdue' => $rows->filter->isOverdue()->count(),
                'Total cost (₱)' => number_format((float) $rows->sum('cost'), 2),
            ],
            'csv' => $this->table(
                ['Task #', 'Scheduled', 'Property No', 'Equipment', 'Task', 'Priority', 'Assigned To', 'Technician', 'Status', 'Overdue',
                    'Actions Taken', 'Parts Used', 'Cost', 'Completed', 'Issue #'],
                $rows->map(fn ($t) => [
                    $t->id, $t->scheduled_date?->toDateString(), $t->equipment->property_no, $t->equipment->name, $t->task, $t->priority,
                    $t->assignee?->name, $t->technician, $t->status, $t->isOverdue() ? 'Yes' : 'No', $t->actions_taken, $t->parts_used,
                    $t->cost, $t->completed_at?->toDateString(), $t->issue_report_id,
                ])
            ),
        ];
    }

    private function issues(array $f, Request $request): array
    {
        $rows = IssueReport::with(['equipment', 'reporter'])->withCount('comments')->filter($f, $request->user())->orderBy('report_date')->get();

        return [
            'rows' => $rows,
            'summary' => collect(IssueReport::STATUSES)->mapWithKeys(fn ($s) => [IssueReport::LABELS[$s] => $rows->where('status', $s)->count()])->all()
                + ['Urgent' => $rows->where('priority', 'Urgent')->count()],
            'csv' => $this->table(
                ['Issue #', 'Date', 'Property No', 'Equipment', 'Problem', 'Priority', 'Reporter', 'Photo', 'Comments', 'Status'],
                $rows->map(fn ($i) => [
                    $i->id, $i->report_date->toDateString(), $i->equipment->property_no, $i->equipment->name, $i->description, $i->priority,
                    $i->reporter->name, $i->photo_path ? 'Yes' : 'No', $i->comments_count, $i->status,
                ])
            ),
        ];
    }

    private function preventive(array $f): array
    {
        $rows = PreventiveSchedule::with('equipment')->filter($f)->orderBy('next_due')->get();
        $label = ['overdue' => 'Overdue', 'today' => 'Due today', 'soon' => 'Due soon', 'ok' => 'Scheduled'];

        return [
            'rows' => $rows,
            'summary' => [
                'Due / overdue' => $rows->filter(fn ($r) => in_array($r->dueState(), ['overdue', 'today'], true))->count(),
                'Total schedules' => $rows->count(),
            ],
            'csv' => $this->table(
                ['Property No', 'Equipment', 'Task', 'Every (days)', 'Last Done', 'Next Due', 'Reminder'],
                $rows->map(fn ($r) => [
                    $r->equipment->property_no, $r->equipment->name, $r->task_type, $r->frequency_days,
                    $r->last_done?->toDateString(), $r->next_due->toDateString(), $label[$r->dueState()],
                ])
            ),
        ];
    }

    private function preventiveLog(array $f): array
    {
        $rows = PreventiveLog::with(['equipment', 'doneBy'])->filter($f)->orderBy('done_on')->get();
        $timed = $rows->filter(fn ($l) => $l->wasOnTime() !== null);

        return [
            'rows' => $rows,
            'summary' => [
                'Tasks done' => $rows->count(),
                'On time' => $timed->filter(fn ($l) => $l->wasOnTime())->count(),
                'Late' => $timed->reject(fn ($l) => $l->wasOnTime())->count(),
            ],
            'csv' => $this->table(
                ['Done On', 'Due On', 'On Time', 'Property No', 'Equipment', 'Task', 'Done By', 'Notes'],
                $rows->map(fn ($l) => [
                    $l->done_on->toDateString(), $l->due_on?->toDateString(), $l->wasOnTime() === null ? '' : ($l->wasOnTime() ? 'Yes' : 'No'),
                    $l->equipment->property_no, $l->equipment->name, $l->task_type, $l->doneBy?->name, $l->notes,
                ])
            ),
        ];
    }

    private function labUsage(array $f, Request $request): array
    {
        // "date" from the booking page applies unless a range was chosen in the download menu.
        $rows = LabBooking::with(['students.equipment', 'lab'])->filter($f, $request->user()->canDo('bookings', 'edit'))
            ->orderBy('booking_date')->orderBy('start_time')->get();
        $used = $rows->whereNotNull('time_in');
        $showNames = $request->user()->canDo('bookings', 'edit');

        return [
            'rows' => $rows,
            'summary' => [
                'Sessions' => $rows->count(),
                'Sessions held' => $used->count(),
                'Total students' => (int) $used->sum('number_of_students'),
                'Total hours used' => round($used->sum(fn ($b) => $b->durationMinutes() ?? 0) / 60, 1),
                'Overstays' => $rows->where('overstay_minutes', '>', 0)->count(),
                'Overstay minutes' => (int) $rows->sum('overstay_minutes'),
            ],
            'showNames' => $showNames,
            'csv' => $this->table(
                ['Date', 'Laboratory', 'Section', 'Teacher', 'Purpose', 'Start', 'End', 'Time In', 'Time Out', 'Students', 'Overstay (min)', 'Status']
                    + ($showNames ? [12 => 'Student Names (PC)'] : []),
                $rows->map(fn ($b) => array_merge([
                    $b->booking_date->toDateString(), $b->labName(), $b->section, $b->teacher_in_charge, $b->purpose, $b->start_time, $b->end_time,
                    $b->time_in?->format('H:i'), $b->time_out?->format('H:i'), $b->number_of_students, $b->overstay_minutes, $b->status,
                ], $showNames ? [$b->students->map(fn ($s) => $s->student_name.($s->equipment ? ' ('.$s->equipment->property_no.')' : ''))->join('; ')] : []))
            ),
        ];
    }

    private function activity(array $f): array
    {
        $rows = ActivityLog::with('user')->filter($f)->latest('created_at')->latest('id')->limit(5000)->get();

        return [
            'rows' => $rows,
            'summary' => $rows->countBy('event')->all(),
            'csv' => $this->table(
                ['Date & Time', 'User', 'Event', 'Record Type', 'Record #', 'Description', 'Changes', 'IP Address'],
                $rows->map(fn ($l) => [
                    $l->created_at->format('Y-m-d H:i:s'), $l->user?->name ?? 'System', $l->event, $l->subjectLabel(), $l->subject_id,
                    $l->description, implode(' | ', $l->changeLines()), $l->ip_address,
                ])
            ),
        ];
    }

    private function table(array $headings, Collection $rows): array
    {
        return ['headings' => array_values($headings), 'rows' => $rows];
    }

    /** CSV with a UTF-8 byte-order mark so Excel shows ñ and ₱ correctly. */
    private function csv(array $table, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($table) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $table['headings']);
            foreach ($table['rows'] as $row) {
                // Prevent spreadsheet formula injection from user-entered text.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Readable description of the filters, printed under the report title. */
    private function filterLines(array $f): array
    {
        $lines = [];
        if (! empty($f['from']) || ! empty($f['to'])) {
            $lines[] = 'Period: '.(! empty($f['from']) ? Carbon::parse($f['from'])->format('M j, Y') : 'start').' – '.(! empty($f['to']) ? Carbon::parse($f['to'])->format('M j, Y') : 'today');
        } elseif (! empty($f['date']) && $f['date'] !== 'all') {
            $lines[] = 'Date: '.Carbon::parse($f['date'])->format('l, F j, Y');
        }
        foreach (['status' => 'Status', 'priority' => 'Priority', 'type' => 'Type', 'q' => 'Search', 'section' => 'Section', 'filter' => 'Show'] as $key => $label) {
            if (! empty($f[$key]) && ! in_array($f[$key], ['all', 'active'], true)) {
                $lines[] = $label.': '.$f[$key];
            }
        }
        if (! empty($f['lab']) && ($lab = Lab::find($f['lab']))) {
            $lines[] = 'Laboratory: '.$lab->name;
        }

        return $lines;
    }
}
