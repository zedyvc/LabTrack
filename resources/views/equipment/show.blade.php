@extends('layouts.app')
@section('title', $equipment->property_no)

@php
    use App\Models\ActivityLog;
    use App\Models\Equipment;
    use App\Models\IssueReport;
    use App\Models\MaintenanceTask;
    $user = auth()->user();
    $warranty = $equipment->warrantyActive();

    $openIssues = $equipment->issueReports->where('status', '!=', 'Resolved');
    $openTasks = $equipment->maintenanceTasks->where('status', '!=', 'Completed');
    $showPreventive = $user->canDo('preventive') && ($equipment->preventiveSchedules->isNotEmpty() || $equipment->preventiveLogs->isNotEmpty());
    $showChanges = $user->isAdmin() && $activity->isNotEmpty();

    // Sub-tabs, same pattern as Lab booking: key => [label, icon, count, needs attention?]
    $tabs = [
        'overview' => ['Overview', 'bi-info-circle', null, false],
        'usage' => ['Usage', 'bi-person-workspace', $history->count(), false],
        'maintenance' => ['Maintenance', 'bi-tools', $equipment->maintenanceTasks->count(), $openTasks->isNotEmpty()],
        'issues' => ['Issues', 'bi-exclamation-triangle', $equipment->issueReports->count(), $openIssues->isNotEmpty()],
    ];
    if ($showPreventive) {
        $tabs['preventive'] = ['Preventive', 'bi-calendar-check', $equipment->preventiveSchedules->count(), false];
    }
    if ($showChanges) {
        $tabs['changes'] = ['Change history', 'bi-clock-history', null, false];
    }
    $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'overview';
    $nextService = $user->canDo('preventive') ? $equipment->preventiveSchedules->first() : null;
@endphp

@section('content')
    <x-page-header :title="$equipment->property_no.' · '.$equipment->name" :back="route('equipment.index')" back-label="Equipment">
        <x-slot:meta>
            <x-pill :variant="Equipment::statusBadge($equipment->status)">{{ $equipment->status }}</x-pill>
            @if ($warranty !== null)
                <x-pill :variant="$warranty ? 'brand' : 'secondary'" class="pill-plain"><i class="bi bi-shield-check" aria-hidden="true"></i> {{ $warranty ? 'Under warranty' : 'Warranty ended' }}</x-pill>
            @endif
            <span>{{ $equipment->type }}{{ $equipment->brand_model ? ' · '.$equipment->brand_model : '' }}{{ $equipment->location ? ' · '.$equipment->location : '' }}</span>
        </x-slot:meta>
        @if ($user->canDo('equipment', 'edit'))
            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#equipmentModal"
                    data-action="{{ route('equipment.update', $equipment) }}" data-method="PUT" data-title="Edit Equipment" data-submit="Save Changes"
                    data-fill="{{ json_encode(\App\Support\EquipmentForm::fill($equipment)) }}">
                <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit
            </button>
        @endif
        <div class="dropdown">
            <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('equipment.labels', ['ids' => [$equipment->id]]) }}" target="_blank"><i class="bi bi-printer me-2" aria-hidden="true"></i>Print QR label</a></li>
                @if ($equipment->status !== 'Archived' && $user->canDo('equipment', 'delete'))
                    <li><hr class="dropdown-divider"></li>
                    <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#archiveModal"
                                data-action="{{ route('equipment.archive', $equipment) }}" data-method="PATCH" data-title="Archive {{ $equipment->property_no }}"
                                data-fill="{{ json_encode(['disposed_at' => today()->toDateString()]) }}"><i class="bi bi-archive me-2" aria-hidden="true"></i>Archive</button></li>
                @endif
            </ul>
        </div>
        @if ($equipment->status !== 'Archived' && $user->canDo('issues', 'create'))
            <a href="{{ route('issues.index', ['report' => $equipment->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Report issue</a>
        @endif
    </x-page-header>

    @if ($equipment->status === 'Archived')
        <div class="alert alert-warning py-2">
            <i class="bi bi-archive me-1" aria-hidden="true"></i><strong>Archived</strong>
            @if ($equipment->disposal_reason) – {{ $equipment->disposal_reason }}@endif
            @if ($equipment->disposed_at) on {{ $equipment->disposed_at->format('F j, Y') }}@endif
            @if ($equipment->disposal_reference) · Ref. {{ $equipment->disposal_reference }}@endif
            @if ($equipment->disposal_remarks)<div class="small mt-1">{{ $equipment->disposal_remarks }}</div>@endif
        </div>
    @endif

    <nav class="subtabs" aria-label="Equipment sections">
        @foreach ($tabs as $key => [$label, $icon, $count, $attention])
            <a href="{{ route('equipment.show', $key === 'overview' ? [$equipment] : [$equipment, 'tab' => $key]) }}" class="{{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}
                @if ($count)<span class="tab-count {{ $attention ? 'is-attention' : '' }}">{{ $count }}</span>@endif
            </a>
        @endforeach
    </nav>

    {{-- ================= Overview ================= --}}
    @if ($tab === 'overview')
        <div class="card lab-status mb-3">
            <div class="lab-status-item">
                <i class="bi bi-person lab-status-icon" aria-hidden="true"></i>
                <div class="min-w-0">
                    <div class="lab-status-label">Last used by</div>
                    @if ($lastUse)
                        <div class="lab-status-value text-truncate">{{ $lastUse->student_name }} · {{ $lastUse->section }}</div>
                        <div class="lab-status-hint text-truncate">
                            {{ $lastUse->time_in->format('M j') }} · {{ $lastUse->time_in->format('g:i A') }} – {{ $lastUse->time_out?->format('g:i A') ?? 'still in use' }}
                            @if ($user->canDo('bookings', 'view')) · <a href="{{ route('bookings.show', $lastUse->lab_booking_id) }}">View session</a>@endif
                        </div>
                    @else
                        <div class="lab-status-value text-muted">No recorded use yet</div>
                        <div class="lab-status-hint" title="Appears once this unit is assigned to a student in a booking that has been timed in.">Not assigned in a session</div>
                    @endif
                </div>
            </div>
            <div class="lab-status-item">
                <span class="status-dot {{ $openIssues->isNotEmpty() ? 'is-busy' : 'is-free' }}" aria-hidden="true"></span>
                <div>
                    <div class="lab-status-label">Open issues</div>
                    <div class="lab-status-value">{{ $openIssues->count() }}</div>
                    <div class="lab-status-hint">
                        @if ($openIssues->isNotEmpty())<a href="{{ route('equipment.show', [$equipment, 'tab' => 'issues']) }}">See issues</a>@else Nothing reported @endif
                    </div>
                </div>
            </div>
            <div class="lab-status-item">
                @if ($nextService)
                    @php $overdue = $nextService->next_due->lt(today()); @endphp
                    <i class="bi bi-calendar-check lab-status-icon" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="lab-status-label">Next service</div>
                        <div class="lab-status-value {{ $overdue ? 'text-danger' : '' }}">{{ $nextService->next_due->format('M j, Y') }}</div>
                        <div class="lab-status-hint text-truncate">{{ $nextService->task_type }}{{ $overdue ? ' · overdue' : '' }}</div>
                    </div>
                @else
                    <i class="bi bi-shield-check lab-status-icon" aria-hidden="true"></i>
                    <div>
                        <div class="lab-status-label">Warranty</div>
                        <div class="lab-status-value">{{ $equipment->warranty_until?->format('M j, Y') ?? 'Not recorded' }}</div>
                        <div class="lab-status-hint">
                            @if ($warranty === true){{ (int) today()->diffInDays($equipment->warranty_until) }} days left @elseif ($warranty === false) Ended @else — @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><h2 class="card-title-sm">Details</h2></div>
                    <div class="card-body">
                        <div class="d-flex gap-4 align-items-start">
                            <dl class="dl-grid dl-compact mb-0 flex-grow-1">
                                <dt>Property No.</dt><dd class="fw-semibold">{{ $equipment->property_no }}</dd>
                                <dt>Name</dt><dd>{{ $equipment->name }}</dd>
                                <dt>Type</dt><dd>{{ $equipment->type }}</dd>
                                <dt>Brand / Model</dt><dd>{{ $equipment->brand_model ?: '—' }}</dd>
                                <dt>Serial No.</dt><dd>{{ $equipment->serial_no ?: '—' }}</dd>
                                <dt>Date acquired</dt><dd>{{ $equipment->date_acquired?->format('F j, Y') ?? '—' }}</dd>
                                @if ($labs->count() > 1)<dt>Laboratory</dt><dd>{{ $equipment->lab?->name ?? '—' }}</dd>@endif
                                <dt>Location</dt><dd>{{ $equipment->location ?: '—' }}</dd>
                                <dt>Record added</dt><dd>{{ $equipment->created_at->format('M j, Y') }}</dd>
                            </dl>
                            <div class="text-center d-none d-sm-block">
                                <div class="qr-box" title="Scan to open this page">{!! $qr !!}</div>
                                <a href="{{ route('equipment.labels', ['ids' => [$equipment->id]]) }}" target="_blank" class="cell-sub d-inline-block mt-1"><i class="bi bi-printer" aria-hidden="true"></i> Print label</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 d-flex flex-column gap-3">
                <div class="card">
                    <div class="card-header"><h2 class="card-title-sm">Property office</h2></div>
                    <div class="card-body">
                        <dl class="dl-grid dl-compact mb-0">
                            <dt>Accountable</dt><dd>{{ $equipment->accountable_person ?: '—' }}</dd>
                            <dt>Cost</dt><dd>{{ $equipment->acquisition_cost !== null ? '₱'.number_format((float) $equipment->acquisition_cost, 2) : '—' }}</dd>
                            <dt>Supplier</dt><dd>{{ $equipment->supplier ?: '—' }}</dd>
                            <dt>Warranty until</dt><dd>{{ $equipment->warranty_until?->format('F j, Y') ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>

                @if ($equipment->parent || $equipment->components->isNotEmpty())
                    <div class="card">
                        <div class="card-header"><h2 class="card-title-sm">Workstation</h2><div class="card-sub">Units that belong together</div></div>
                        <ul class="list-group list-group-flush">
                            @if ($equipment->parent)
                                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <span>Part of <a href="{{ route('equipment.show', $equipment->parent) }}" class="fw-semibold">{{ $equipment->parent->property_no }}</a> · {{ $equipment->parent->name }}</span>
                                    <x-pill :variant="Equipment::statusBadge($equipment->parent->status)">{{ $equipment->parent->status }}</x-pill>
                                </li>
                            @endif
                            @foreach ($equipment->components as $c)
                                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <span><a href="{{ route('equipment.show', $c) }}" class="fw-semibold">{{ $c->property_no }}</a> · {{ $c->name }} <span class="cell-sub">({{ $c->type }})</span></span>
                                    <x-pill :variant="Equipment::statusBadge($c->status)">{{ $c->status }}</x-pill>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ================= Usage ================= --}}
    @if ($tab === 'usage')
        <div class="card">
            <div class="card-header"><h2 class="card-title-sm">Usage history</h2><div class="card-sub">Sessions where this unit was assigned to a student (latest {{ $history->count() }})</div></div>
            @if ($history->isEmpty())
                <div class="empty-state"><i class="bi bi-person-workspace" aria-hidden="true"></i><p>No recorded use yet. Sessions appear once this unit is assigned to a student and the booking is timed in.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover table-cards">
                        <thead><tr><th>Date</th><th>Student</th><th>Section</th><th>Time in – out</th></tr></thead>
                        <tbody>
                        @foreach ($history as $h)
                            <tr>
                                <td class="cell-primary text-nowrap">{{ $h->time_in->format('M j, Y') }}</td>
                                <td data-label="Student">{{ $h->student_name }}</td>
                                <td data-label="Section">{{ $h->section }}</td>
                                <td data-label="Time" class="text-nowrap">{{ $h->time_in->format('g:i A') }} – {{ $h->time_out?->format('g:i A') ?? 'now' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- ================= Maintenance ================= --}}
    @if ($tab === 'maintenance')
        <div class="card">
            <div class="card-header"><h2 class="card-title-sm">Maintenance history</h2><div class="card-sub">Repairs and service jobs on this unit</div></div>
            @if ($equipment->maintenanceTasks->isEmpty())
                <div class="empty-state"><i class="bi bi-tools" aria-hidden="true"></i><p>No maintenance recorded.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover table-cards">
                        <thead><tr><th>Date</th><th>Task</th><th>Actions taken</th><th>Cost</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach ($equipment->maintenanceTasks as $t)
                            <tr>
                                <td class="cell-primary text-nowrap">{{ ($t->completed_at ?? $t->scheduled_date)?->format('M j, Y') ?? '—' }}</td>
                                <td data-label="Task">{{ $t->task }}<div class="cell-sub">{{ $t->assignee?->name }}{{ $t->technician ? ' · '.$t->technician : '' }}</div></td>
                                <td data-label="Actions" class="small">{{ $t->actions_taken ?: '—' }}@if ($t->parts_used)<div class="cell-sub">Parts: {{ $t->parts_used }}</div>@endif</td>
                                <td data-label="Cost" class="text-nowrap">{{ $t->cost !== null ? '₱'.number_format((float) $t->cost, 2) : '—' }}</td>
                                <td data-label="Status"><x-pill :variant="MaintenanceTask::statusBadge($t->status)">{{ $t->status }}</x-pill></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- ================= Issues ================= --}}
    @if ($tab === 'issues')
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div><h2 class="card-title-sm">Issue history</h2><div class="card-sub">Problems reported on this unit</div></div>
                @if ($equipment->status !== 'Archived' && $user->canDo('issues', 'create'))
                    <a href="{{ route('issues.index', ['report' => $equipment->id]) }}" class="btn btn-sm btn-soft-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Report issue</a>
                @endif
            </div>
            @if ($equipment->issueReports->isEmpty())
                <div class="empty-state"><i class="bi bi-check-circle" aria-hidden="true"></i><p>No issues reported.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover table-cards">
                        <thead><tr><th>Date</th><th>Problem</th><th>Reporter</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach ($equipment->issueReports as $i)
                            <tr>
                                <td class="cell-primary text-nowrap">{{ $i->report_date->format('M j, Y') }}</td>
                                <td data-label="Problem">
                                    @if ($user->isStaff() || $i->isOwnedBy($user))
                                        <a href="{{ route('issues.show', $i) }}">{{ \Illuminate\Support\Str::limit($i->description, 60) }}</a>
                                    @else
                                        {{ \Illuminate\Support\Str::limit($i->description, 60) }}
                                    @endif
                                </td>
                                <td data-label="Reporter">{{ $i->reporter->name }}</td>
                                <td data-label="Status"><x-pill :variant="IssueReport::statusBadge($i->status)">{{ IssueReport::LABELS[$i->status] }}</x-pill></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- ================= Preventive ================= --}}
    @if ($tab === 'preventive')
        @if ($equipment->preventiveSchedules->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Schedules</h2><div class="card-sub">Regular service for this unit</div></div>
                <div class="table-responsive">
                    <table class="table table-cards">
                        <thead><tr><th>Task</th><th>Every</th><th>Last done</th><th>Next due</th></tr></thead>
                        <tbody>
                        @foreach ($equipment->preventiveSchedules as $p)
                            <tr>
                                <td class="cell-primary">{{ $p->task_type }}</td>
                                <td data-label="Every">{{ $p->frequency_days }} days</td>
                                <td data-label="Last done">{{ $p->last_done?->format('M j, Y') ?? '—' }}</td>
                                <td data-label="Next due" class="{{ $p->next_due->lt(today()) ? 'text-danger fw-semibold' : '' }}">{{ $p->next_due->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        @if ($equipment->preventiveLogs->isNotEmpty())
            <div class="card">
                <div class="card-header"><h2 class="card-title-sm">Completion log</h2><div class="card-sub">Latest {{ $equipment->preventiveLogs->count() }} completed tasks</div></div>
                <div class="table-responsive">
                    <table class="table table-cards">
                        <thead><tr><th>Done on</th><th>Task</th><th>By</th><th>On time</th><th>Notes</th></tr></thead>
                        <tbody>
                        @foreach ($equipment->preventiveLogs as $l)
                            <tr>
                                <td class="cell-primary text-nowrap">{{ $l->done_on->format('M j, Y') }}</td>
                                <td data-label="Task">{{ $l->task_type }}</td>
                                <td data-label="By">{{ $l->doneBy?->name ?? '—' }}</td>
                                <td data-label="On time">
                                    @if ($l->wasOnTime() === null) — @else
                                        <x-pill :variant="$l->wasOnTime() ? 'success' : 'warning'">{{ $l->wasOnTime() ? 'On time' : 'Late' }}</x-pill>
                                    @endif
                                </td>
                                <td data-label="Notes" class="small">{{ $l->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- ================= Change history (admin) ================= --}}
    @if ($tab === 'changes')
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><h2 class="card-title-sm">Change history</h2><div class="card-sub">Who changed this record, and what changed</div></div>
                <a href="{{ route('admin.activity', ['subject' => 'Equipment', 'q' => $equipment->property_no]) }}" class="small">Full activity log</a>
            </div>
            <div class="card-body">
                <ul class="timeline">
                    @foreach ($activity as $a)
                        <li style="--dot: var(--lt-{{ ['success' => 'success', 'primary' => 'blue', 'danger' => 'danger', 'info' => 'info'][ActivityLog::eventBadge($a->event)] ?? 'neutral' }})">
                            <div class="small fw-semibold">{{ ucfirst($a->event) }} by {{ $a->user?->name ?? 'System' }}</div>
                            @foreach ($a->changeLines() as $line)<div class="cell-sub">{{ $line }}</div>@endforeach
                            <div class="cell-sub">{{ $a->created_at->format('M j, Y g:i A') }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
@endsection

@push('modals')
    @if ($user->canDo('equipment', 'edit'))
        @include('equipment._modal')
    @endif
    @if ($user->canDo('equipment', 'delete'))
        @include('equipment._archive')
    @endif
@endpush
