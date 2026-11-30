{{-- Report body for the PDF downloads. --}}
@php $peso = fn ($v) => $v !== null ? 'PHP '.number_format((float) $v, 2) : '—'; @endphp
@switch($type)
    @case('inventory')
        <table class="rt">
            <thead><tr><th>Property No.</th><th>Equipment</th><th>Type</th><th>Brand / Model</th><th>Serial No.</th><th>Acquired</th><th>Location</th><th>Accountable</th><th>Cost</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->property_no }}</td>
                    <td>{{ $r->name }}@if ($r->parent)<br><small>Part of {{ $r->parent->property_no }}</small>@endif</td>
                    <td>{{ $r->type }}</td><td>{{ $r->brand_model }}</td>
                    <td>{{ $r->serial_no }}</td><td>{{ $r->date_acquired?->format('M j, Y') }}</td><td>{{ $r->location }}</td>
                    <td>{{ $r->accountable_person }}</td><td class="num">{{ $r->acquisition_cost !== null ? $peso($r->acquisition_cost) : '' }}</td>
                    <td>{{ $r->status }}@if ($r->disposal_reason)<br><small>{{ $r->disposal_reason }}</small>@endif</td>
                </tr>
            @empty
                <tr><td colspan="10" class="empty">No records.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break

    @case('maintenance')
        <table class="rt">
            <thead><tr><th>Scheduled</th><th>Equipment</th><th>Task</th><th>Priority</th><th>Assigned To</th><th>Status</th><th>Actions Taken</th><th>Parts</th><th>Cost</th><th>Completed</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->scheduled_date?->format('M j, Y') ?? '—' }}@if ($r->isOverdue())<br><span class="tag-over">OVERDUE</span>@endif</td>
                    <td>{{ $r->equipment->property_no }}<br><small>{{ $r->equipment->name }}</small></td>
                    <td>{{ $r->task }}</td><td>{{ $r->priority }}</td>
                    <td>{{ $r->assignee?->name ?? '—' }}@if ($r->technician)<br><small>{{ $r->technician }}</small>@endif</td><td>{{ $r->status }}</td>
                    <td>{{ $r->actions_taken ?: '—' }}</td><td>{{ $r->parts_used ?: '—' }}</td><td class="num">{{ $peso($r->cost) }}</td>
                    <td>{{ $r->completed_at?->format('M j, Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="empty">No records.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break

    @case('issues')
        <table class="rt">
            <thead><tr><th>#</th><th>Date</th><th>Equipment</th><th>Problem</th><th>Priority</th><th>Reporter</th><th>Photo</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->id }}</td><td>{{ $r->report_date->format('M j, Y') }}</td>
                    <td>{{ $r->equipment->property_no }}<br><small>{{ $r->equipment->name }}</small></td>
                    <td>{{ $r->description }}</td><td>{{ $r->priority }}</td><td>{{ $r->reporter->name }}</td><td>{{ $r->photo_path ? 'Yes' : 'No' }}</td>
                    <td>{{ \App\Models\IssueReport::LABELS[$r->status] }} ({{ $r->status }})</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">No records.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break

    @case('preventive')
        <table class="rt">
            <thead><tr><th>Equipment</th><th>Task</th><th>Every</th><th>Last Done</th><th>Next Due</th><th>Reminder</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                @php $s = $r->dueState(); @endphp
                <tr>
                    <td>{{ $r->equipment->property_no }}<br><small>{{ $r->equipment->name }}</small></td>
                    <td>{{ $r->task_type }}</td><td>{{ $r->frequency_days }} days</td>
                    <td>{{ $r->last_done?->format('M j, Y') ?? 'Never' }}</td><td>{{ $r->next_due->format('M j, Y') }}</td>
                    <td>{{ ['overdue' => 'OVERDUE', 'today' => 'Due today', 'soon' => 'Due soon', 'ok' => 'Scheduled'][$s] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No records.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break

    @case('preventive-log')
        <table class="rt">
            <thead><tr><th>Done On</th><th>Equipment</th><th>Task</th><th>Due</th><th>On Time</th><th>Done By</th><th>Notes</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->done_on->format('M j, Y') }}</td>
                    <td>{{ $r->equipment->property_no }}<br><small>{{ $r->equipment->name }}</small></td>
                    <td>{{ $r->task_type }}</td><td>{{ $r->due_on?->format('M j, Y') ?? '—' }}</td>
                    <td>{{ $r->wasOnTime() === null ? '—' : ($r->wasOnTime() ? 'Yes' : 'Late') }}</td>
                    <td>{{ $r->doneBy?->name ?? '—' }}</td><td>{{ $r->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No records.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break

    @case('lab-usage')
        <table class="rt">
            <thead><tr><th>Date</th><th>Section</th><th>Teacher</th><th>Purpose</th><th>Schedule</th><th>Time In</th><th>Time Out</th><th>Students</th><th>Overstay</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->booking_date->format('M j, Y') }}</td><td>{{ $r->section }}</td><td>{{ $r->teacher_in_charge }}</td>
                    <td>{{ $r->purpose ?: '—' }}</td><td>{{ $r->scheduleLabel() }}</td>
                    <td>{{ $r->time_in?->format('g:i A') ?? '—' }}</td><td>{{ $r->time_out?->format('g:i A') ?? '—' }}</td>
                    <td>{{ $r->number_of_students }}</td>
                    <td>{{ $r->overstay_minutes ? $r->overstay_minutes.' min' : ($r->isOverstaying() ? '+'.$r->currentOverstayMinutes().' min (in use)' : '—') }}</td>
                    <td>{{ $r->status }}</td>
                </tr>
                @if ($showNames && $r->students->isNotEmpty())
                    <tr class="sub">
                        <td></td>
                        <td colspan="9"><small><b>Students:</b>
                            @foreach ($r->students as $s){{ $s->student_name }}@if ($s->equipment) ({{ $s->equipment->property_no }})@endif{{ ! $loop->last ? ', ' : '' }}@endforeach
                        </small></td>
                    </tr>
                @endif
            @empty
                <tr><td colspan="10" class="empty">No sessions in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break

    @case('activity')
        <table class="rt">
            <thead><tr><th>Date &amp; Time</th><th>User</th><th>Event</th><th>Record</th><th>Description</th><th>Changes</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->created_at->format('M j, Y g:i A') }}</td><td>{{ $r->user?->name ?? 'System' }}</td><td>{{ $r->event }}</td>
                    <td>{{ $r->subjectLabel() }}{{ $r->subject_id ? ' #'.$r->subject_id : '' }}</td><td>{{ $r->description }}</td>
                    <td><small>{!! implode('<br>', array_map('e', $r->changeLines())) !!}</small></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No records.</td></tr>
            @endforelse
            </tbody>
        </table>
        @break
@endswitch

<div class="summary">
    <b>Report Summary</b><br>
    This report contains {{ $rows->count() }} record(s) from the laboratory monitoring system.
    @if (! empty($summary))
        <br>
        @foreach ($summary as $k => $v)
            <span class="chip">{{ str_replace('₱', 'PHP', $k) }}: <b>{{ $v }}</b></span>
        @endforeach
    @endif
</div>
