@extends('layouts.app')
@section('title', 'Issue #'.$issue->id)

@php
    use App\Models\IssueReport;
    use App\Models\MaintenanceTask;
    $user = auth()->user();
    $openTasks = $issue->maintenanceTasks->where('status', '!=', 'Completed')->count();
@endphp

@section('content')
    <x-page-header :title="'Issue #'.$issue->id.' · '.$issue->equipment->property_no" :back="route('issues.index')" back-label="Issue reports">
        <x-slot:meta>
            <x-pill :variant="IssueReport::statusBadge($issue->status)">{{ IssueReport::LABELS[$issue->status] }}</x-pill>
            @if ($issue->priority !== 'Normal')<x-pill :variant="IssueReport::priorityBadge($issue->priority)" class="pill-plain"><i class="bi bi-flag" aria-hidden="true"></i> {{ $issue->priority }}</x-pill>@endif
            <span>Reported {{ $issue->report_date->format('M j, Y') }} by {{ $issue->reporter->name }}</span>
        </x-slot:meta>
        @if ($user->canDo('issues', 'edit'))
            <form method="POST" action="{{ route('issues.status', $issue) }}" class="dropdown">
                @csrf @method('PATCH')
                <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    Status: {{ IssueReport::LABELS[$issue->status] }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach (IssueReport::STATUSES as $s)
                        @php $blocked = $s === 'Resolved' && $openTasks && $issue->status !== 'Resolved'; @endphp
                        <li>
                            <button class="dropdown-item d-flex align-items-center gap-2" name="status" value="{{ $s }}" @disabled($s === $issue->status || $blocked)>
                                <span class="legend-dot" style="background: var(--lt-{{ ['primary' => 'blue', 'warning' => 'warning', 'success' => 'success'][IssueReport::statusBadge($s)] }})"></span>
                                {{ IssueReport::LABELS[$s] }}
                                @if ($s === $issue->status)<i class="bi bi-check2 ms-auto" aria-hidden="true"></i>@endif
                            </button>
                            @if ($blocked)<div class="px-3 pb-2 cell-sub" style="max-width:240px">Finish the open maintenance task first. Completing it resolves this issue.</div>@endif
                        </li>
                    @endforeach
                </ul>
            </form>
        @endif
        @if ($user->canDo('maintenance', 'create') && $issue->status !== 'Resolved')
            <a href="{{ route('maintenance.index', ['issue' => $issue->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-tools me-1" aria-hidden="true"></i>Create task</a>
        @endif
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Report details</h2></div>
                <div class="card-body">
                    <dl class="dl-grid">
                        <dt>Equipment</dt>
                        <dd>
                            @if ($user->canDo('equipment'))
                                <a href="{{ route('equipment.show', $issue->equipment) }}">{{ $issue->equipment->property_no }} · {{ $issue->equipment->name }}</a>
                            @else
                                {{ $issue->equipment->property_no }} · {{ $issue->equipment->name }}
                            @endif
                            <div class="cell-sub">{{ $issue->equipment->location }} · Unit status: {{ $issue->equipment->status }}</div>
                        </dd>
                        <dt>Reporter</dt><dd>{{ $issue->reporter->name }} <span class="cell-sub">· {{ $issue->reporter->isReporter() ? ucfirst($issue->reporter->reporter_type ?? 'reporter') : $issue->reporter->role_label }}</span></dd>
                        @if ($issue->submitter && $issue->submitted_by !== $issue->reporter_id)
                            <dt>Encoded by</dt><dd>{{ $issue->submitter->name }}</dd>
                        @endif
                        <dt>Priority</dt><dd>{{ $issue->priority }}</dd>
                        <dt>Date reported</dt><dd>{{ $issue->report_date->format('F j, Y') }}</dd>
                        <dt>Submitted</dt><dd>{{ $issue->created_at->format('M j, Y g:i A') }}</dd>
                    </dl>
                    <div class="fw-semibold small mb-1">Problem description</div>
                    <div class="text-block">{{ $issue->description }}</div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Linked maintenance tasks</h2></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Task</th><th>Assigned to</th><th>Scheduled</th><th>Status</th><th>Actions taken</th></tr></thead>
                        <tbody>
                        @forelse ($issue->maintenanceTasks as $t)
                            <tr>
                                <td>{{ $t->task }}</td>
                                <td>{{ $t->assignee?->name ?? '—' }}</td>
                                <td>{{ $t->scheduled_date?->format('M j, Y') ?? '—' }}</td>
                                <td><x-pill :variant="MaintenanceTask::statusBadge($t->status)">{{ $t->status }}</x-pill></td>
                                <td class="small">{{ $t->actions_taken ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No maintenance task yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card" id="comments">
                <div class="card-header">
                    <h2 class="card-title-sm"><i class="bi bi-chat-left-text me-1"></i>Conversation ({{ $issue->comments->count() }})</h2>
                    <div class="card-sub">Messages between the reporter and the laboratory staff</div>
                </div>
                <div class="card-body">
                    @forelse ($issue->comments as $c)
                        <div class="comment {{ $c->user?->isStaff() ? 'is-staff' : '' }}">
                            <span class="lt-avatar">{{ $c->user?->initials ?? '?' }}</span>
                            <div class="flex-grow-1">
                                <div class="small"><b>{{ $c->user?->name ?? 'Former user' }}</b>
                                    <span class="cell-sub">· {{ $c->user?->role_label }} · {{ $c->created_at->format('M j, g:i A') }}</span></div>
                                <div class="comment-body">{{ $c->body }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small mb-2">No messages yet. Ask a question or add an update below.</div>
                    @endforelse

                    <form method="POST" action="{{ route('issues.comments.store', $issue) }}" class="mt-3">
                        @csrf
                        <label class="form-label" for="comment-body">Add a message</label>
                        <textarea id="comment-body" name="body" rows="2" maxlength="2000" required class="form-control @error('body', 'comment') is-invalid @enderror"
                                  placeholder="{{ $user->isStaff() ? 'e.g., The keyboard was replaced. Please check if it works.' : 'e.g., The problem happens again after restarting.' }}">{{ old('body') }}</textarea>
                        <x-field-error name="body" bag="comment" />
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="cell-sub"><i class="bi bi-bell"></i> {{ $user->isStaff() ? 'The reporter' : 'The laboratory staff' }} will be notified.</span>
                            <button class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Send</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            @if ($user->isStaff())
                <div class="last-used mb-3">
                    <div class="lbl mb-1">Unit last used by</div>
                    @if ($lastUse)
                        <div class="who">{{ $lastUse->student_name }} · {{ $lastUse->section }}</div>
                        <div class="small">{{ $lastUse->time_in->format('M j, Y · g:i A') }} – {{ $lastUse->time_out?->format('g:i A') ?? 'still in use' }} · {{ $lastUse->teacher_in_charge }}</div>
                        <a href="{{ route('bookings.show', $lastUse->lab_booking_id) }}" class="small">View session to follow up</a>
                    @else
                        <div class="text-muted">No recorded use yet</div>
                    @endif
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h2 class="card-title-sm">Photo evidence</h2></div>
                <div class="card-body text-center">
                    @if ($issue->photo_path)
                        <a href="{{ route('issues.photo', $issue) }}" target="_blank">
                            <img src="{{ route('issues.photo', $issue) }}" alt="Photo evidence for issue #{{ $issue->id }}" class="img-fluid rounded border" style="max-height: 360px">
                        </a>
                    @else
                        <div class="empty-state py-3"><i class="bi bi-image"></i>No photo uploaded.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
