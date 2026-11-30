@extends('layouts.app')
@section('title', 'Maintenance')

@php
    use App\Models\MaintenanceTask;
    use App\Models\IssueReport;
    $user = auth()->user();
@endphp

@section('content')
    @php $moreActive = (int) ($priority !== null && $priority !== ''); @endphp
    <x-page-header title="Maintenance" subtitle="Repairs and service jobs, most urgent first.">
        <x-export-menu type="maintenance" :dated="true" label="maintenance tasks" />
        @if ($user->canDo('maintenance', 'create'))
            <button class="btn btn-primary btn-sm" id="addTaskBtn" data-bs-toggle="modal" data-bs-target="#taskModal"
                    data-action="{{ route('maintenance.store') }}" data-method="POST" data-title="Add Maintenance Task" data-submit="Add Task"
                    data-fill="{{ json_encode($fromIssue
                        ? ['equipment_id' => $fromIssue->equipment_id, 'issue_report_id' => $fromIssue->id, 'task' => 'Repair: '.\Illuminate\Support\Str::limit($fromIssue->description, 200, ''), 'scheduled_date' => today()->toDateString(), 'status' => 'Pending', 'assigned_to' => $user->id, 'priority' => $fromIssue->priority]
                        : ['scheduled_date' => today()->toDateString(), 'status' => 'Pending', 'priority' => 'Normal', 'assigned_to' => $user->isStaff() ? $user->id : '']) }}">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add task
            </button>
        @endif
    </x-page-header>

    @if ($overdueCount > 0 && $status !== 'overdue')
        <div class="alert alert-danger d-flex flex-wrap align-items-center gap-2 py-2">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <div class="flex-grow-1"><strong>{{ $overdueCount }}</strong> task(s) are past their scheduled date.</div>
            <a href="{{ route('maintenance.index', ['status' => 'overdue']) }}" class="btn btn-sm btn-light">Show overdue</a>
        </div>
    @endif

    <div class="card">
        <form method="GET">
            <div class="toolbar">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search task, unit, or technician" aria-label="Search tasks">
                <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Status">
                    <option value="">All statuses</option>
                    <option value="open" @selected($status === 'open')>Not completed</option>
                    <option value="overdue" @selected($status === 'overdue')>Overdue</option>
                    @foreach (MaintenanceTask::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'In Progress' ? 'In progress' : $s }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#taskFilters" aria-expanded="{{ $moreActive ? 'true' : 'false' }}" aria-controls="taskFilters">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>More filters @if ($moreActive)<span class="filter-count">{{ $moreActive }}</span>@endif
                </button>
                <button class="btn btn-sm btn-light" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
                <span class="ms-auto cell-sub">{{ $tasks->total() }} task(s)</span>
            </div>
            <div class="collapse toolbar-more {{ $moreActive ? 'show' : '' }}" id="taskFilters">
                <div class="toolbar">
                    <label class="small text-muted" for="f-priority">Priority</label>
                    <select id="f-priority" name="priority" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">Any</option>
                        @foreach (MaintenanceTask::PRIORITIES as $p)
                            <option value="{{ $p }}" @selected($priority === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                    @if ($moreActive)<a href="{{ route('maintenance.index', array_filter(['q' => $search, 'status' => $status])) }}" class="small ms-auto">Clear</a>@endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-cards">
                <thead><tr><th>Equipment</th><th>Task</th><th>Date</th><th>Assigned to</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($tasks as $t)
                    @php $overdue = $t->isOverdue(); @endphp
                    <tr>
                        <td class="cell-primary">
                            <a href="{{ route('equipment.show', $t->equipment) }}" class="fw-semibold text-decoration-none">{{ $t->equipment->property_no }}</a>
                            <div class="cell-sub">{{ $t->equipment->name }}</div>
                        </td>
                        <td data-label="Task" style="max-width:340px">
                            <div>
                                {{ $t->task }}
                                <div class="cell-sub d-flex flex-wrap gap-2 mt-1">
                                    @if ($t->priority !== 'Normal')<x-pill :variant="IssueReport::priorityBadge($t->priority)" class="pill-plain">{{ $t->priority }}</x-pill>@endif
                                    @if ($t->issueReport)<a href="{{ route('issues.show', $t->issueReport) }}">Issue #{{ $t->issue_report_id }}</a>@endif
                                    @if ($t->cost !== null)<span>₱{{ number_format((float) $t->cost, 2) }}</span>@endif
                                </div>
                                @if ($t->actions_taken)<div class="cell-sub"><i class="bi bi-check2" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($t->actions_taken, 80) }}</div>@endif
                            </div>
                        </td>
                        <td data-label="Date" class="text-nowrap">
                            <div>
                                {{ $t->scheduled_date?->format('M j, Y') ?? '—' }}
                                @if ($overdue)<div><x-pill variant="danger">Overdue {{ (int) $t->scheduled_date->diffInDays(today()) }}d</x-pill></div>@endif
                                @if ($t->completed_at)<div class="cell-sub">Done {{ $t->completed_at->format('M j, Y') }}</div>@endif
                            </div>
                        </td>
                        <td data-label="Assigned to"><div>{{ $t->assignee?->name ?? '—' }}@if ($t->technician)<div class="cell-sub">{{ $t->technician }}</div>@endif</div></td>
                        <td data-label="Status"><x-pill :variant="MaintenanceTask::statusBadge($t->status)">{{ $t->status === 'In Progress' ? 'In progress' : $t->status }}</x-pill></td>
                        <td class="text-end text-nowrap cell-actions">
                            <div class="actions">
                                @if ($user->canDo('maintenance', 'edit') && $t->status !== 'Completed')
                                    <button class="btn btn-act btn-soft-success" data-bs-toggle="modal" data-bs-target="#completeModal"
                                            data-action="{{ route('maintenance.complete', $t) }}" data-method="PATCH" data-title="Complete: {{ $t->equipment->property_no }}"
                                            data-fill="{{ json_encode(['completed_at' => today()->toDateString(), 'actions_taken' => $t->actions_taken, 'parts_used' => $t->parts_used, 'cost' => $t->cost !== null ? (string) $t->cost : '', 'mark_working' => 1]) }}">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i> Complete
                                    </button>
                                @endif
                                @if ($user->canDo('maintenance', 'edit') || $user->canDo('maintenance', 'delete'))
                                    <div class="dropdown">
                                        <button class="btn btn-icon btn-ghost" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for task #{{ $t->id }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($user->canDo('maintenance', 'edit'))
                                                <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#taskModal"
                                                            data-action="{{ route('maintenance.update', $t) }}" data-method="PUT" data-title="Edit Maintenance Task" data-submit="Save Changes"
                                                            data-fill="{{ json_encode($t->only(['equipment_id', 'issue_report_id', 'task', 'priority', 'assigned_to', 'technician', 'status', 'actions_taken', 'parts_used']) + ['cost' => $t->cost !== null ? (string) $t->cost : '', 'scheduled_date' => $t->scheduled_date?->toDateString(), 'completed_at' => $t->completed_at?->toDateString()]) }}">
                                                        <i class="bi bi-pencil me-2" aria-hidden="true"></i>Edit</button></li>
                                            @endif
                                            @if ($user->canDo('maintenance', 'delete'))
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form method="POST" action="{{ route('maintenance.destroy', $t) }}" data-confirm="“{{ \Illuminate\Support\Str::limit($t->task, 60) }}” on {{ $t->equipment->property_no }} will be moved to the recycle bin. The administrator can restore it."
                                                          data-confirm-title="Delete maintenance task?" data-confirm-ok="Move to recycle bin" data-confirm-variant="danger">
                                                        @csrf @method('DELETE')
                                                        <button class="dropdown-item text-danger"><i class="bi bi-trash me-2" aria-hidden="true"></i>Delete</button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><p class="empty-line text-center">No tasks match these filters. @if ($search || $status || $moreActive)<a href="{{ route('maintenance.index') }}">Clear filters</a>@endif</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($tasks->hasPages())
            <div class="card-body border-top py-2">{{ $tasks->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @php $isOld = old('_modal') === 'taskModal'; @endphp
    <div class="modal fade" id="taskModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('maintenance.store') }}">
                    <x-modal-state id="taskModal" :action="route('maintenance.store')" title="Add Maintenance Task" />
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Add Maintenance Task</h5>
                            <div class="modal-sub">Record the repair or inspection details.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Equipment</label>
                                <select name="equipment_id" class="form-select @error('equipment_id', 'task') is-invalid @enderror" required data-default="">
                                    <option value="">Select existing equipment</option>
                                    @foreach ($equipmentOptions as $e)
                                        <option value="{{ $e->id }}" @selected($isOld && old('equipment_id') == $e->id)>{{ $e->property_no }} · {{ $e->name }} ({{ $e->status }})</option>
                                    @endforeach
                                </select>
                                <x-field-error name="equipment_id" bag="task" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Linked issue report <span class="text-muted fw-normal">(optional)</span></label>
                                <select name="issue_report_id" class="form-select" data-default="">
                                    <option value="">None</option>
                                    @foreach ($openIssues as $i)
                                        <option value="{{ $i->id }}" @selected($isOld && old('issue_report_id') == $i->id)>#{{ $i->id }} · {{ $i->equipment->property_no }} – {{ \Illuminate\Support\Str::limit($i->description, 45) }}</option>
                                    @endforeach
                                    @if ($fromIssue && ! $openIssues->contains('id', $fromIssue->id))
                                        <option value="{{ $fromIssue->id }}">#{{ $fromIssue->id }} · {{ $fromIssue->equipment->property_no }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Task Description</label>
                                <input name="task" class="form-control @error('task', 'task') is-invalid @enderror" value="{{ $isOld ? old('task') : '' }}" placeholder="Example: Replace keyboard" required maxlength="255">
                                <x-field-error name="task" bag="task" />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-select" data-default="Normal">
                                    @foreach (MaintenanceTask::PRIORITIES as $p)
                                        <option value="{{ $p }}" @selected(($isOld ? old('priority') : 'Normal') === $p)>{{ $p }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 col-6">
                                <label class="form-label">Schedule Date</label>
                                <input type="date" name="scheduled_date" class="form-control" value="{{ $isOld ? old('scheduled_date') : '' }}">
                            </div>
                            <div class="col-md-4 col-6">
                                <label class="form-label">Assigned To</label>
                                <select name="assigned_to" class="form-select" data-default="">
                                    <option value="">Unassigned</option>
                                    @foreach ($staff as $s)
                                        <option value="{{ $s->id }}" @selected($isOld && old('assigned_to') == $s->id)>{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Outside technician <span class="text-muted fw-normal">(optional)</span></label>
                                <input name="technician" class="form-control" value="{{ $isOld ? old('technician') : '' }}" placeholder="Name or service shop" maxlength="100">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" data-default="Pending">
                                    @foreach (MaintenanceTask::STATUSES as $s)
                                        <option value="{{ $s }}" @selected(($isOld ? old('status') : 'Pending') === $s)>{{ $s }}</option>
                                    @endforeach
                                </select>
                                <div class="cell-sub mt-1">In Progress marks the unit Under Repair. Completed resolves the linked issue and marks the unit Working.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Actions Taken</label>
                                <textarea name="actions_taken" rows="2" class="form-control @error('actions_taken', 'task') is-invalid @enderror" placeholder="Required when the task is Completed">{{ $isOld ? old('actions_taken') : '' }}</textarea>
                                <x-field-error name="actions_taken" bag="task" />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Parts used <span class="text-muted fw-normal">(optional)</span></label>
                                <input name="parts_used" class="form-control" value="{{ $isOld ? old('parts_used') : '' }}" placeholder="e.g., 8GB DDR4 RAM" maxlength="1000">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label">Cost (₱)</label>
                                <input type="number" step="0.01" min="0" name="cost" class="form-control @error('cost', 'task') is-invalid @enderror" value="{{ $isOld ? old('cost') : '' }}">
                                <x-field-error name="cost" bag="task" />
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label">Completion Date</label>
                                <input type="date" name="completed_at" class="form-control" value="{{ $isOld ? old('completed_at') : '' }}" max="{{ today()->toDateString() }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-3">Add Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @php $isOldC = old('_modal') === 'completeModal'; @endphp
    <div class="modal fade" id="completeModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form method="POST" action="#">
                    <x-modal-state id="completeModal" action="#" method="PATCH" title="Complete task" />
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Complete task</h5>
                            <div class="modal-sub">Saved in the equipment's maintenance history.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Actions Taken</label>
                            <textarea name="actions_taken" rows="3" class="form-control @error('actions_taken', 'complete') is-invalid @enderror" required>{{ $isOldC ? old('actions_taken') : '' }}</textarea>
                            <x-field-error name="actions_taken" bag="complete" />
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-7">
                                <label class="form-label">Parts used <span class="text-muted fw-normal">(optional)</span></label>
                                <input name="parts_used" class="form-control" value="{{ $isOldC ? old('parts_used') : '' }}" maxlength="1000">
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label">Cost (₱)</label>
                                <input type="number" step="0.01" min="0" name="cost" class="form-control" value="{{ $isOldC ? old('cost') : '' }}">
                                <x-field-error name="cost" bag="complete" />
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Completion Date</label>
                            <input type="date" name="completed_at" class="form-control" value="{{ $isOldC ? old('completed_at') : today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            <x-field-error name="completed_at" bag="complete" />
                        </div>
                        <div class="form-check">
                            <input type="hidden" name="mark_working" value="0">
                            <input class="form-check-input" type="checkbox" name="mark_working" value="1" id="markWorking" checked data-default-checked>
                            <label class="form-check-label small" for="markWorking">Mark the unit as <b>Working</b> again</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm px-3">Mark Completed</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    @if ($fromIssue && $user->canDo('maintenance', 'create') && ! old('_modal'))
        <script>document.addEventListener('DOMContentLoaded', () => document.getElementById('addTaskBtn')?.click());</script>
    @endif
@endpush
