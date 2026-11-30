@extends('layouts.app')
@section('title', 'Preventive Schedule')

@php
    use App\Models\Equipment;
    use App\Models\PreventiveSchedule;
    $user = auth()->user();
    $isOld = old('_modal') === 'scheduleModal';
    $isOldD = old('_modal') === 'doneModal';
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Preventive Maintenance</h1>
            <p class="lt-page-sub">Regular cleaning, software updates, and inspections. Every completed task is kept in the completion log.</p>
        </div>
        <div class="seg" role="tablist" aria-label="View">
            <a href="{{ route('preventive.index') }}" class="{{ $view === 'schedules' ? 'active' : '' }}" role="tab" aria-selected="{{ $view === 'schedules' ? 'true' : 'false' }}"><i class="bi bi-calendar-check me-1"></i>Schedules</a>
            <a href="{{ route('preventive.index', ['view' => 'log']) }}" class="{{ $view === 'log' ? 'active' : '' }}" role="tab" aria-selected="{{ $view === 'log' ? 'true' : 'false' }}"><i class="bi bi-journal-check me-1"></i>Completion log</a>
        </div>
    </div>

    @if ($dueCount > 0 && $view === 'schedules')
        <div class="alert alert-warning py-2"><i class="bi bi-bell-fill me-1"></i><strong>{{ $dueCount }}</strong> preventive task(s) are due today or overdue.</div>
    @endif

    @if ($view === 'schedules')
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div>
                    <h2 class="card-title-sm">Schedules</h2>
                    <div class="card-sub">{{ $schedules->total() }} schedule(s)</div>
                </div>
                <div class="d-flex gap-2">
                    <x-export-menu type="preventive" label="preventive schedules" />
                    @if ($user->canDo('preventive', 'create'))
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#scheduleModal"
                                data-action="{{ route('preventive.store') }}" data-method="POST" data-title="Add Preventive Schedule" data-submit="Add Schedule"
                                data-fill="{{ json_encode(['task_type' => 'Cleaning', 'frequency_days' => 30]) }}">
                            <i class="bi bi-plus-lg me-1"></i>Add Schedule
                        </button>
                    @endif
                </div>
            </div>

            <form method="GET" class="toolbar">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search equipment or task…" aria-label="Search schedules">
                <div class="ms-auto d-flex gap-2 align-items-center">
                    <span class="small text-muted">Show:</span>
                    <select name="filter" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()" aria-label="Show">
                        <option value="all" @selected($filter === 'all')>All schedules</option>
                        <option value="due" @selected($filter === 'due')>Due today / overdue</option>
                        <option value="soon" @selected($filter === 'soon')>Due within {{ PreventiveSchedule::DUE_SOON_DAYS }} days</option>
                    </select>
                    <button class="btn btn-sm btn-light" aria-label="Search"><i class="bi bi-search"></i></button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Equipment</th><th>Task</th><th>Last done</th><th>Next due</th><th>Reminder</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    @forelse ($schedules as $p)
                        @include('preventive._state', ['p' => $p])
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar-check"></i>No preventive schedules found.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($schedules->hasPages())
                <div class="card-body border-top py-2">{{ $schedules->links() }}</div>
            @endif
        </div>
    @else
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div>
                    <h2 class="card-title-sm">Completion log</h2>
                    <div class="card-sub">{{ $logs->total() }} completed task(s) · on time means done on or before the due date</div>
                </div>
                <x-export-menu type="preventive-log" label="the completion log" module="preventive" :from="$from" :to="$to" />
            </div>
            <form method="GET" class="toolbar">
                <input type="hidden" name="view" value="log">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search equipment, task, notes…" aria-label="Search log">
                <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
                    <div class="input-group input-group-sm" style="width:auto">
                        <span class="input-group-text">From</span>
                        <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm" aria-label="From">
                    </div>
                    <div class="input-group input-group-sm" style="width:auto">
                        <span class="input-group-text">To</span>
                        <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm" aria-label="To">
                    </div>
                    <button class="btn btn-sm btn-light" aria-label="Apply"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Done on</th><th>Equipment</th><th>Task</th><th>Due</th><th>Result</th><th>Done by</th><th>Notes</th></tr></thead>
                    <tbody>
                    @forelse ($logs as $l)
                        <tr>
                            <td class="text-nowrap">{{ $l->done_on->format('M j, Y') }}</td>
                            <td><a href="{{ route('equipment.show', $l->equipment) }}" class="fw-semibold text-decoration-none">{{ $l->equipment->property_no }}</a><div class="cell-sub">{{ $l->equipment->name }}</div></td>
                            <td>{{ $l->task_type }}</td>
                            <td class="text-nowrap">{{ $l->due_on?->format('M j, Y') ?? '—' }}</td>
                            <td>
                                @if ($l->wasOnTime() === null) — @else
                                    <x-pill :variant="$l->wasOnTime() ? 'success' : 'warning'">{{ $l->wasOnTime() ? 'On time' : 'Late '.(int) $l->due_on->diffInDays($l->done_on).'d' }}</x-pill>
                                @endif
                            </td>
                            <td>{{ $l->doneBy?->name ?? '—' }}</td>
                            <td class="small" style="max-width:260px">{{ $l->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-journal"></i>No completed preventive tasks yet. Use <b>Done</b> on a schedule to record one.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="card-body border-top py-2">{{ $logs->links() }}</div>
            @endif
        </div>
    @endif
@endsection

@push('modals')
    <div class="modal fade" id="doneModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form method="POST" action="#">
                    <x-modal-state id="doneModal" action="#" method="PATCH" title="Record as done" />
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Record as done</h5>
                            <div class="modal-sub">Saved in the completion log; the next due date moves forward.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Done on</label>
                            <input type="date" name="done_on" class="form-control" value="{{ $isOldD ? old('done_on') : today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            <x-field-error name="done_on" bag="done" />
                        </div>
                        <div class="mb-1">
                            <label class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea name="notes" rows="2" class="form-control" maxlength="1000" placeholder="e.g., Cleaned fans, removed dust, updated Windows">{{ $isOldD ? old('notes') : '' }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm px-3"><i class="bi bi-check2-circle me-1"></i>Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="scheduleModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form method="POST" action="{{ route('preventive.store') }}">
                    <x-modal-state id="scheduleModal" :action="route('preventive.store')" title="Add Preventive Schedule" />
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Add Preventive Schedule</h5>
                            <div class="modal-sub">Set how often the task repeats.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Equipment</label>
                            <select name="equipment_id" class="form-select @error('equipment_id', 'schedule') is-invalid @enderror" data-default="">
                                <option value="">Select existing equipment</option>
                                @foreach ($equipmentOptions as $e)
                                    <option value="{{ $e->id }}" @selected($isOld && old('equipment_id') == $e->id)>{{ $e->property_no }} · {{ $e->name }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="equipment_id" bag="schedule" />
                        </div>
                        <div class="mb-3" data-show-when-method="POST">
                            <label class="form-label">…or apply to every unit of type <span class="text-muted fw-normal">(optional)</span></label>
                            <select name="apply_type" class="form-select" data-default="">
                                <option value="">— single unit only —</option>
                                @foreach (Equipment::TYPES as $t)
                                    <option value="{{ $t }}" @selected($isOld && old('apply_type') === $t)>All {{ $t }} units</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-7">
                                <label class="form-label">Task type</label>
                                <input name="task_type" class="form-control @error('task_type', 'schedule') is-invalid @enderror" list="taskTypes" value="{{ $isOld ? old('task_type') : 'Cleaning' }}" required maxlength="100">
                                <datalist id="taskTypes">
                                    @foreach (PreventiveSchedule::TASK_TYPES as $t)<option value="{{ $t }}">@endforeach
                                </datalist>
                                <x-field-error name="task_type" bag="schedule" />
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label">Repeat every (days)</label>
                                <input type="number" min="1" max="730" name="frequency_days" class="form-control @error('frequency_days', 'schedule') is-invalid @enderror" value="{{ $isOld ? old('frequency_days') : 30 }}" required>
                                <x-field-error name="frequency_days" bag="schedule" />
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label">Last done</label>
                                <input type="date" name="last_done" class="form-control" value="{{ $isOld ? old('last_done') : '' }}" max="{{ today()->toDateString() }}">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Next due</label>
                                <input type="date" name="next_due" class="form-control" value="{{ $isOld ? old('next_due') : '' }}">
                            </div>
                        </div>
                        <div class="cell-sub mt-2">Leave "Next due" blank to compute it from "Last done" + frequency (or today if never done).</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-3">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endpush
