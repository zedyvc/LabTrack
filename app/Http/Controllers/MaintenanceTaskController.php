<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Corrective maintenance: Reported → In Progress → Resolved.
 *
 * Status side effects (kept simple and visible to the custodian):
 *  - a task In Progress puts the unit Under Repair and its linked issue In Progress;
 *  - completing a task resolves the linked issue and, if chosen, marks the unit Working again;
 *  - re-opening a completed task, or removing the last open task, re-opens the issue.
 */
class MaintenanceTaskController extends Controller
{
    public const FILTERS = ['q', 'status', 'priority'];

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTERS);

        $tasks = MaintenanceTask::with(['equipment', 'assignee', 'issueReport'])
            ->filter($filters)
            ->orderByRaw("case status when 'In Progress' then 0 when 'Scheduled' then 1 when 'Pending' then 2 else 3 end")
            ->orderByRaw("case priority when 'Urgent' then 0 when 'High' then 1 when 'Normal' then 2 else 3 end")
            ->orderBy('scheduled_date')
            ->paginate(\App\Support\PerPage::from($request))->withQueryString();

        return view('maintenance.index', [
            'tasks' => $tasks,
            'status' => $filters['status'] ?? null,
            'priority' => $filters['priority'] ?? null,
            'search' => trim((string) ($filters['q'] ?? '')),
            'overdueCount' => MaintenanceTask::overdue()->count(),
            'equipmentOptions' => Equipment::selectable()->orderBy('property_no')->get(),
            'staff' => User::active()->staff()->orderBy('name')->get(),
            'openIssues' => IssueReport::with('equipment')->where('status', '!=', 'Resolved')->latest()->get(),
            'fromIssue' => $request->query('issue') ? IssueReport::with('equipment')->find($request->query('issue')) : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $task = DB::transaction(function () use ($data) {
            $task = MaintenanceTask::create($data);
            $this->applySideEffects($task, true);

            return $task;
        });
        $this->notifyAssignee($task);

        return redirect()->route('maintenance.index')->with('success', 'Maintenance task was added.');
    }

    public function update(Request $request, MaintenanceTask $task)
    {
        $data = $this->validated($request, $task);
        $previousAssignee = $task->assigned_to;

        DB::transaction(function () use ($task, $data, $request) {
            $task->update($data);
            $this->applySideEffects($task, $request->boolean('mark_working', true));
        });
        if ($task->assigned_to && $task->assigned_to !== $previousAssignee) {
            $this->notifyAssignee($task);
        }

        return back()->with('success', 'Maintenance task was updated.');
    }

    /** Quick "Complete" action with the actions taken. */
    public function complete(Request $request, MaintenanceTask $task)
    {
        $data = $request->validateWithBag('complete', [
            'actions_taken' => ['required', 'string', 'max:2000'],
            'completed_at' => ['required', 'date', 'before_or_equal:today'],
            'parts_used' => ['nullable', 'string', 'max:1000'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ]);
        $data = array_filter($data, fn ($v) => $v !== null && $v !== '') + ['actions_taken' => $data['actions_taken']];

        DB::transaction(function () use ($task, $data, $request) {
            $task->update($data + ['status' => 'Completed']);
            $this->applySideEffects($task, $request->boolean('mark_working'));
        });

        return back()->with('success', 'Task marked as Completed and saved to the equipment\'s maintenance history.');
    }

    /** Moves the task to the recycle bin; an issue left without open tasks goes back to "New". */
    public function destroy(MaintenanceTask $task)
    {
        DB::transaction(function () use ($task) {
            $issue = $task->issueReport;
            $task->delete();
            if ($issue && $issue->status === 'In Progress' && ! $issue->maintenanceTasks()->exists()) {
                $issue->update(['status' => 'Reported']);
            }
        });

        return back()->with('success', 'Maintenance task was moved to the recycle bin.');
    }

    private function validated(Request $request, ?MaintenanceTask $task = null): array
    {
        $data = $request->validateWithBag('task', [
            'equipment_id' => ['required', Rule::exists('equipment', 'id')->where(fn ($q) => $q->where('status', '!=', 'Archived'))],
            'issue_report_id' => ['nullable', Rule::exists('issue_reports', 'id')->whereNull('deleted_at')],
            'task' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', Rule::in(MaintenanceTask::PRIORITIES)],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'technician' => ['nullable', 'string', 'max:100'],
            'scheduled_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(MaintenanceTask::STATUSES)],
            'actions_taken' => ['nullable', 'string', 'max:2000', 'required_if:status,Completed'],
            'parts_used' => ['nullable', 'string', 'max:1000'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'completed_at' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'equipment_id.exists' => 'Select an existing equipment record that is not archived.',
            'actions_taken.required_if' => 'Describe the actions taken before marking the task Completed.',
        ], ['equipment_id' => 'equipment', 'assigned_to' => 'assigned person']);

        if (! empty($data['issue_report_id'])) {
            $issue = IssueReport::find($data['issue_report_id']);
            if ($issue && $issue->equipment_id != $data['equipment_id']) {
                $data['equipment_id'] = $issue->equipment_id;
            }
        }

        $data['priority'] = $data['priority'] ?? 'Normal';
        if ($data['status'] === 'Completed') {
            $data['completed_at'] = $data['completed_at'] ?? today()->toDateString();
        } else {
            $data['completed_at'] = null;
        }

        return $data;
    }

    private function applySideEffects(MaintenanceTask $task, bool $markWorking): void
    {
        $task->loadMissing(['equipment', 'issueReport']);
        $issue = $task->issueReport;

        if ($task->status === 'In Progress' && $task->equipment->status !== 'Archived') {
            $task->equipment->update(['status' => 'Under Repair']);
        }

        if ($task->status !== 'Completed' && $issue && in_array($issue->status, ['Reported', 'Resolved'], true)) {
            // Work has started (or was re-opened): the issue is being checked.
            $this->setIssueStatus($issue, 'In Progress');
        }

        if ($task->status === 'Completed') {
            if ($issue && ! $issue->hasOpenTasks()) {
                $this->setIssueStatus($issue, 'Resolved');
            }
            if ($markWorking && $task->equipment->status !== 'Archived') {
                $task->equipment->update(['status' => 'Working']);
            }
        }
    }

    private function setIssueStatus(IssueReport $issue, string $status): void
    {
        if ($issue->status === $status) {
            return;
        }
        $issue->update(['status' => $status]);
        Notify::user(
            $issue->reporter,
            "Issue #{$issue->id} is now ".IssueReport::LABELS[$status],
            $status === 'Resolved' ? "{$issue->equipment->property_no} was repaired." : "{$issue->equipment->property_no} is being checked by the custodian.",
            route('issues.show', $issue), $status === 'Resolved' ? 'bi-check2-circle' : 'bi-hourglass-split',
            $status === 'Resolved' ? 'success' : 'warning'
        );
    }

    private function notifyAssignee(MaintenanceTask $task): void
    {
        $task->loadMissing(['assignee', 'equipment']);
        Notify::user(
            $task->assignee,
            "Task assigned to you: {$task->equipment->property_no}",
            $task->task.($task->scheduled_date ? ' · '.$task->scheduled_date->format('M j') : ''),
            route('maintenance.index', ['q' => $task->equipment->property_no]), 'bi-tools', $task->priority === 'Urgent' ? 'danger' : 'primary'
        );
    }
}
