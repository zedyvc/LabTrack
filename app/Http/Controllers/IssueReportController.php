<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IssueReportController extends Controller
{
    public const FILTERS = ['q', 'status', 'priority', 'mine'];

    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->only(self::FILTERS);

        $issues = IssueReport::with(['equipment', 'reporter'])
            ->withCount('comments')
            ->filter($filters, $user)
            ->latest('report_date')->latest('id')
            ->paginate(\App\Support\PerPage::from($request))->withQueryString();

        return view('issues.index', array_merge([
            'issues' => $issues,
            'status' => $filters['status'] ?? null,
            'priority' => $filters['priority'] ?? null,
            'search' => trim((string) ($filters['q'] ?? '')),
            'mine' => $request->boolean('mine'),
        ], $this->formData($request)));
    }

    public function show(Request $request, IssueReport $issue)
    {
        $this->authorizeView($request->user(), $issue);
        $issue->load(['equipment', 'reporter', 'submitter', 'maintenanceTasks.assignee', 'comments.user']);

        return view('issues.show', [
            'issue' => $issue,
            'lastUse' => $issue->equipment->lastUse(),
            'staff' => User::active()->staff()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $staff = $user->isStaff();

        // Reporters always report as themselves.
        if (! $staff) {
            $request->merge(['reporter_id' => $user->id, 'status' => 'Reported']);
        }

        $data = $request->validateWithBag('issue', [
            'equipment_id' => ['required', Rule::exists('equipment', 'id')->where(fn ($q) => $q->where('status', '!=', 'Archived'))],
            'reporter_id' => ['required', Rule::exists('users', 'id')->where('is_active', true)],
            'report_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::in(IssueReport::PRIORITIES)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('labtrack.photo_max_kb')],
            'status' => ['required', Rule::in(IssueReport::STATUSES)],
            'unit_unusable' => ['nullable', 'boolean'],
        ], [
            'equipment_id.exists' => 'Select an existing equipment record that is not archived.',
            'reporter_id.required' => 'Select the reporter from the list of active accounts.',
            'reporter_id.exists' => 'Select the reporter from the list of active accounts.',
        ], [
            'equipment_id' => 'equipment', 'reporter_id' => 'reporter',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('issue-photos', 'local');
        }
        $unusable = (bool) ($data['unit_unusable'] ?? false);
        unset($data['photo'], $data['unit_unusable']);
        $data['submitted_by'] = $user->id;
        $data['priority'] = $data['priority'] ?? ($unusable ? 'High' : 'Normal');

        $issue = IssueReport::create($data);

        // Take a broken unit out of service so it cannot be assigned to students.
        $equipment = $issue->equipment;
        if ($unusable && $equipment->status === 'Working') {
            $equipment->update(['status' => 'Defective']);
        }

        Notify::staff(
            "New issue: {$equipment->property_no}".($issue->priority === 'Urgent' ? ' (Urgent)' : ''),
            Str::limit($issue->description, 90).' — reported by '.$issue->reporter->name,
            route('issues.show', $issue), 'bi-exclamation-triangle', $issue->priority === 'Urgent' ? 'danger' : 'warning'
        );

        $message = "Issue report #{$issue->id} was submitted.";
        if ($unusable && $equipment->fresh()->status === 'Defective') {
            $message .= " {$equipment->property_no} was marked Defective so it will not be assigned to students.";
        }

        return redirect()->route('issues.index')->with('success', $message);
    }

    /** Staff correct a report: equipment, description, reporter, priority, date, status, or the photo. */
    public function update(Request $request, IssueReport $issue)
    {
        $data = $request->validateWithBag('issue', [
            'equipment_id' => ['required', Rule::exists('equipment', 'id')->where(fn ($q) => $q->where('status', '!=', 'Archived'))],
            // The original reporter stays valid even if their account was deactivated since.
            'reporter_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $issue->reporter_id))],
            'report_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(IssueReport::PRIORITIES)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('labtrack.photo_max_kb')],
            'status' => ['required', Rule::in(IssueReport::STATUSES)],
        ], [
            'equipment_id.exists' => 'Select an existing equipment record that is not archived.',
            'reporter_id.required' => 'Select the reporter from the list of active accounts.',
            'reporter_id.exists' => 'Select the reporter from the list of active accounts.',
        ], ['equipment_id' => 'equipment', 'reporter_id' => 'reporter']);

        if ($data['status'] === 'Resolved' && $issue->status !== 'Resolved' && $issue->hasOpenTasks()) {
            return back()->with('error', "Issue #{$issue->id} still has a maintenance task that is not completed. Complete the task first; that resolves the issue automatically.");
        }

        if ($request->hasFile('photo')) {
            if ($issue->photo_path) {
                Storage::disk('local')->delete($issue->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('issue-photos', 'local');
        }
        unset($data['photo']);

        $oldStatus = $issue->status;
        $issue->update($data);

        if ($oldStatus !== $issue->status) {
            Notify::user($issue->reporter, "Issue #{$issue->id} is now ".IssueReport::LABELS[$issue->status],
                "{$issue->equipment->property_no}: ".Str::limit($issue->description, 80),
                route('issues.show', $issue), $issue->status === 'Resolved' ? 'bi-check2-circle' : 'bi-hourglass-split',
                $issue->status === 'Resolved' ? 'success' : 'warning');
        }

        return back()->with('success', "Issue report #{$issue->id} was updated.");
    }

    public function updateStatus(Request $request, IssueReport $issue)
    {
        $data = $request->validate(['status' => ['required', Rule::in(IssueReport::STATUSES)]]);

        // Keep the issue and its maintenance tasks consistent.
        if ($data['status'] === 'Resolved' && $issue->hasOpenTasks()) {
            return back()->with('error', "Issue #{$issue->id} still has a maintenance task that is not completed. Complete the task first; that resolves the issue automatically.");
        }

        $old = $issue->status;
        $issue->update($data);

        if ($old !== $issue->status) {
            Notify::user(
                $issue->reporter,
                "Issue #{$issue->id} is now ".IssueReport::LABELS[$issue->status],
                "{$issue->equipment->property_no}: ".Str::limit($issue->description, 80),
                route('issues.show', $issue), $issue->status === 'Resolved' ? 'bi-check2-circle' : 'bi-hourglass-split',
                $issue->status === 'Resolved' ? 'success' : 'warning'
            );
        }

        return back()->with('success', "Issue #{$issue->id} is now ".IssueReport::LABELS[$issue->status].' ('.$issue->status.').');
    }

    /** Moves the report to the recycle bin (the administrator can restore it). */
    public function destroy(IssueReport $issue)
    {
        $issue->delete();

        return redirect()->route('issues.index')->with('success', "Issue report #{$issue->id} was moved to the recycle bin.");
    }

    public function comment(Request $request, IssueReport $issue)
    {
        $user = $request->user();
        $this->authorizeView($user, $issue);

        $data = $request->validateWithBag('comment', ['body' => ['required', 'string', 'max:2000']], [], ['body' => 'comment']);
        $issue->comments()->create(['user_id' => $user->id, 'body' => trim($data['body'])]);

        // Tell the other side of the conversation.
        $title = "{$user->name} commented on issue #{$issue->id}";
        $body = Str::limit($data['body'], 90);
        $url = route('issues.show', $issue).'#comments';
        if ($user->isStaff()) {
            Notify::users(array_filter([$issue->reporter, $issue->submitter]), $title, $body, $url, 'bi-chat-left-text');
        } else {
            Notify::staff($title, $body, $url, 'bi-chat-left-text');
        }

        return redirect(route('issues.show', $issue).'#comments')->with('success', 'Your comment was posted.');
    }

    /** Serves an issue photo only to users allowed to see the report. */
    public function photo(Request $request, IssueReport $issue)
    {
        $this->authorizeView($request->user(), $issue);
        abort_unless($issue->photo_path && Storage::disk('local')->exists($issue->photo_path), 404);

        return response()->file(Storage::disk('local')->path($issue->photo_path));
    }

    private function authorizeView(User $user, IssueReport $issue): void
    {
        abort_if($user->isReporter() && ! $issue->isOwnedBy($user), 403, 'You can only view your own reports.');
    }

    /** Equipment and account lists for the "Report an Issue" modal. */
    public function formData(Request $request): array
    {
        $lastUse = Equipment::lastUseMap();

        return [
            'equipmentOptions' => Equipment::selectable()->orderBy('property_no')->get()
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'label' => "{$e->property_no} · {$e->name}",
                    'last' => isset($lastUse[$e->id])
                        ? $lastUse[$e->id]->student_name.' · '.$lastUse[$e->id]->section.' · '
                            .$lastUse[$e->id]->time_in->format('M j, Y g:i A')
                        : null,
                ]),
            'accounts' => $request->user()->isStaff()
                ? User::active()->orderBy('name')->get(['id', 'name', 'username', 'role', 'reporter_type'])
                : collect(),
        ];
    }
}
