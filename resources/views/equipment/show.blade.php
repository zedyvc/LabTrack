@extends('layouts.app')
@section('title', $equipment->property_no)

@php
    use App\Models\ActivityLog;
    use App\Models\Equipment;
    use App\Models\IssueReport;
    use App\Models\MaintenanceTask;
    $user = auth()->user();
    $warranty = $equipment->warrantyActive();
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
            <i class="bi bi-archive me-1"></i><strong>Archived</strong>
            @if ($equipment->disposal_reason) – {{ $equipment->disposal_reason }}@endif
            @if ($equipment->disposed_at) on {{ $equipment->disposed_at->format('F j, Y') }}@endif
            @if ($equipment->disposal_reference) · Ref. {{ $equipment->disposal_reference }}@endif
            @if ($equipment->disposal_remarks)<div class="small mt-1">{{ $equipment->disposal_remarks }}</div>@endif
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Equipment details</h2></div>
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start">
                        <dl class="dl-grid dl-compact mb-0 flex-grow-1">
                            <dt>Property No.</dt><dd class="fw-semibold">{{ $equipment->property_no }}</dd>
                            <dt>Name</dt><dd>{{ $equipment->name }}</dd>
                            <dt>Type</dt><dd>{{ $equipment->type }}</dd>
                            <dt>Brand / Model</dt><dd>{{ $equipment->brand_model ?: '—' }}</dd>
                            <dt>Serial No.</dt><dd>{{ $equipment->serial_no ?: '—' }}</dd>
                            <dt>Date Acquired</dt><dd>{{ $equipment->date_acquired?->format('F j, Y') ?? '—' }}</dd>
                            @if ($labs->count() > 1)<dt>Laboratory</dt><dd>{{ $equipment->lab?->name ?? '—' }}</dd>@endif
                            <dt>Location</dt><dd>{{ $equipment->location ?: '—' }}</dd>
                            <dt>Record added</dt><dd>{{ $equipment->created_at->format('M j, Y') }}</dd>
                        </dl>
                        <div class="text-center d-none d-sm-block">
                            <div class="qr-box" title="Scan to open this page">{!! $qr !!}</div>
                            <div class="cell-sub mt-1">Scan to open</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Property office</h2></div>
                <div class="card-body">
                    <dl class="dl-grid mb-0">
                        <dt>Accountable person</dt><dd>{{ $equipment->accountable_person ?: '—' }}</dd>
                        <dt>Acquisition cost</dt><dd>{{ $equipment->acquisition_cost !== null ? '₱'.number_format((float) $equipment->acquisition_cost, 2) : '—' }}</dd>
                        <dt>Supplier</dt><dd>{{ $equipment->supplier ?: '—' }}</dd>
                        <dt>Warranty until</dt>
                        <dd>
                            {{ $equipment->warranty_until?->format('F j, Y') ?? '—' }}
                            @if ($warranty === true)<span class="cell-sub">({{ (int) today()->diffInDays($equipment->warranty_until) }} days left)</span>@endif
                        </dd>
                    </dl>
                </div>
            </div>

            @if ($equipment->parent || $equipment->components->isNotEmpty())
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-diagram-3 me-1"></i>Workstation</h2></div>
                    <ul class="list-group list-group-flush">
                        @if ($equipment->parent)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Part of <a href="{{ route('equipment.show', $equipment->parent) }}" class="fw-semibold">{{ $equipment->parent->property_no }}</a> · {{ $equipment->parent->name }}</span>
                                <x-pill :variant="Equipment::statusBadge($equipment->parent->status)">{{ $equipment->parent->status }}</x-pill>
                            </li>
                        @endif
                        @foreach ($equipment->components as $c)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><a href="{{ route('equipment.show', $c) }}" class="fw-semibold">{{ $c->property_no }}</a> · {{ $c->name }} <span class="cell-sub">({{ $c->type }})</span></span>
                                <x-pill :variant="Equipment::statusBadge($c->status)">{{ $c->status }}</x-pill>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="last-used mb-3">
                <div class="lbl mb-1">Last used by</div>
                @if ($lastUse)
                    <div class="who">{{ $lastUse->student_name }} · {{ $lastUse->section }}</div>
                    <div class="small">
                        {{ $lastUse->time_in->format('M j, Y') }} ·
                        {{ $lastUse->time_in->format('g:i A') }} – {{ $lastUse->time_out?->format('g:i A') ?? 'still in use' }}
                        · {{ $lastUse->teacher_in_charge }}
                    </div>
                    @if ($user->canDo('bookings', 'view'))
                        <a href="{{ route('bookings.show', $lastUse->lab_booking_id) }}" class="small">View session</a>
                    @endif
                @else
                    <div class="text-muted">No recorded use yet</div>
                    <div class="cell-sub">"Last used by" appears once this unit is assigned to a student in a booking that has been timed in.</div>
                @endif
            </div>

            @if ($user->isAdmin() && $activity->isNotEmpty())
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title-sm">Change history</h2>
                        <a href="{{ route('admin.activity', ['subject' => 'Equipment', 'q' => $equipment->property_no]) }}" class="small">Activity log</a>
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
        </div>

        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Usage history</h2><div class="card-sub">Sessions where this unit was assigned to a student</div></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Student</th><th>Section</th><th>Time in – out</th></tr></thead>
                        <tbody>
                        @forelse ($history as $h)
                            <tr>
                                <td>{{ $h->time_in->format('m/d/Y') }}</td>
                                <td>{{ $h->student_name }}</td>
                                <td>{{ $h->section }}</td>
                                <td>{{ $h->time_in->format('g:i') }}–{{ $h->time_out?->format('g:i A') ?? 'now' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No recorded use yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Maintenance history</h2><div class="card-sub">Repairs and service jobs on this unit</div></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Task</th><th>Actions taken</th><th>Cost</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($equipment->maintenanceTasks as $t)
                            <tr>
                                <td class="text-nowrap">{{ ($t->completed_at ?? $t->scheduled_date)?->format('M j, Y') ?? '—' }}</td>
                                <td>{{ $t->task }}<div class="cell-sub">{{ $t->assignee?->name }}{{ $t->technician ? ' · '.$t->technician : '' }}</div></td>
                                <td class="small">{{ $t->actions_taken ?: '—' }}@if ($t->parts_used)<div class="cell-sub">Parts: {{ $t->parts_used }}</div>@endif</td>
                                <td class="text-nowrap">{{ $t->cost !== null ? '₱'.number_format((float) $t->cost, 2) : '—' }}</td>
                                <td><x-pill :variant="MaintenanceTask::statusBadge($t->status)">{{ $t->status }}</x-pill></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-3">No maintenance recorded.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">Issue history</h2></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Problem</th><th>Reporter</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($equipment->issueReports as $i)
                            <tr>
                                <td class="text-nowrap">{{ $i->report_date->format('M j, Y') }}</td>
                                <td>
                                    @if ($user->isStaff() || $i->isOwnedBy($user))
                                        <a href="{{ route('issues.show', $i) }}">{{ \Illuminate\Support\Str::limit($i->description, 60) }}</a>
                                    @else
                                        {{ \Illuminate\Support\Str::limit($i->description, 60) }}
                                    @endif
                                </td>
                                <td>{{ $i->reporter->name }}</td>
                                <td><x-pill :variant="IssueReport::statusBadge($i->status)">{{ IssueReport::LABELS[$i->status] }}</x-pill></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No issues reported.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($user->canDo('preventive') && ($equipment->preventiveSchedules->isNotEmpty() || $equipment->preventiveLogs->isNotEmpty()))
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title-sm">Preventive maintenance</h2><div class="card-sub">Schedules and the completion log</div></div>
                    @if ($equipment->preventiveSchedules->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Task</th><th>Every</th><th>Last done</th><th>Next due</th></tr></thead>
                                <tbody>
                                @foreach ($equipment->preventiveSchedules as $p)
                                    <tr>
                                        <td>{{ $p->task_type }}</td>
                                        <td>{{ $p->frequency_days }} days</td>
                                        <td>{{ $p->last_done?->format('M j, Y') ?? '—' }}</td>
                                        <td>{{ $p->next_due->format('M j, Y') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if ($equipment->preventiveLogs->isNotEmpty())
                        <div class="table-responsive border-top">
                            <table class="table">
                                <thead><tr><th>Done on</th><th>Task</th><th>By</th><th>On time</th><th>Notes</th></tr></thead>
                                <tbody>
                                @foreach ($equipment->preventiveLogs as $l)
                                    <tr>
                                        <td class="text-nowrap">{{ $l->done_on->format('M j, Y') }}</td>
                                        <td>{{ $l->task_type }}</td>
                                        <td>{{ $l->doneBy?->name ?? '—' }}</td>
                                        <td>
                                            @if ($l->wasOnTime() === null) — @else
                                                <x-pill :variant="$l->wasOnTime() ? 'success' : 'warning'">{{ $l->wasOnTime() ? 'On time' : 'Late' }}</x-pill>
                                            @endif
                                        </td>
                                        <td class="small">{{ $l->notes ?: '—' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection

@push('modals')
    @if ($user->canDo('equipment', 'edit'))
        @include('equipment._modal')
    @endif
    @if ($user->canDo('equipment', 'delete'))
        @include('equipment._archive')
    @endif
@endpush
