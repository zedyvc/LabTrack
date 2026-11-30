@extends('layouts.app')
@section('title', $canManage ? 'Lab Booking' : 'Lab Schedule')
@section('autorefresh', '60')

@php
    use App\Models\LabBooking;
    $user = auth()->user();
    $multiLab = $labs->where('is_active', true)->count() > 1;
    $isOldC = old('_modal') === 'closureModal';
@endphp

@section('content')
    <x-page-header :title="$canManage ? 'Lab booking' : 'Lab schedule'" :subtitle="($canManage ? 'Bookings and walk-ins in the laboratory' : 'When the laboratory is in use').' · now '.now()->format('g:i A')">
        @if ($canManage)
            <div class="dropdown">
                <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More booking actions"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('sections.index') }}"><i class="bi bi-people me-2" aria-hidden="true"></i>Class lists</a></li>
                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#closureModal"
                                data-action="{{ route('bookings.closures.store') }}" data-method="POST"
                                data-fill="{{ json_encode(['closure_date' => ($dateObj ?? today())->toDateString()]) }}"><i class="bi bi-slash-circle me-2" aria-hidden="true"></i>Close the lab (holiday, exams)</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#capacityModal"><i class="bi bi-people-fill me-2" aria-hidden="true"></i>Room capacity</button></li>
                </ul>
            </div>
        @endif
        @if ($user->canDo('bookings', 'create'))
            <a href="{{ route('bookings.create', array_filter(['date' => $dateObj && $dateObj->gte(today()) ? $dateObj->toDateString() : null, 'lab' => $labFilter])) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New booking</a>
        @elseif ($user->canRequestBooking())
            <a href="{{ route('bookings.request') }}" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Request the lab</a>
        @endif
    </x-page-header>

    @if ($canManage && $stats['overstay']->isNotEmpty())
        <div class="alert alert-overstay d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-alarm-fill fs-5"></i>
            <div class="flex-grow-1">
                <strong>Overstay:</strong>
                @foreach ($stats['overstay'] as $o)
                    {{ $o->section }} was scheduled until {{ \Illuminate\Support\Carbon::createFromFormat('H:i', $o->end_time)->format('g:i A') }}
                    (<strong>+{{ $o->currentOverstayMinutes() }} min</strong>){{ ! $loop->last ? ';' : '.' }}
                @endforeach
                Click <b>Time Out</b> when the group leaves.
            </div>
        </div>
    @endif

    {{-- Teacher requests waiting for the custodian --}}
    @if ($canManage && $pendingRequests->isNotEmpty())
        <div class="card mb-3" style="border-color: rgba(var(--lt-accent-rgb), .55)">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="stat-icon bg-soft-accent" style="width:34px;height:34px;font-size:1rem"><i class="bi bi-calendar-plus"></i></span>
                <div>
                    <h2 class="card-title-sm">Booking requests ({{ $pendingRequests->count() }})</h2>
                    <div class="card-sub">Approve to reserve the slot, or decline with a reason. The teacher is notified either way.</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Date</th><th>Time</th><th>Section</th><th>Teacher</th><th>Purpose</th><th class="text-center">Students</th><th class="text-end">Decision</th></tr></thead>
                    <tbody>
                    @foreach ($pendingRequests as $r)
                        <tr>
                            <td class="text-nowrap fw-semibold">{{ $r->booking_date->format('D, M j') }}@if ($multiLab)<div class="cell-sub">{{ $r->labName() }}</div>@endif</td>
                            <td class="text-nowrap">{{ $r->scheduleLabel() }}</td>
                            <td>{{ $r->section }}</td>
                            <td>{{ $r->requester?->name ?? $r->teacher_in_charge }}</td>
                            <td class="small" style="max-width:240px">{{ $r->purpose }}@if ($r->remarks)<div class="cell-sub">{{ $r->remarks }}</div>@endif</td>
                            <td class="text-center">{{ $r->number_of_students }}</td>
                            <td class="text-end">
                                <div class="actions">
                                    <form method="POST" action="{{ route('bookings.approve', $r) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-act btn-success"><i class="bi bi-check-lg"></i> Approve</button>
                                    </form>
                                    <button class="btn btn-act btn-soft-danger" data-bs-toggle="modal" data-bs-target="#declineModal"
                                            data-action="{{ route('bookings.decline', $r) }}" data-method="PATCH" data-title="Decline: {{ $r->section }}, {{ $r->booking_date->format('M j') }}">
                                        <i class="bi bi-x-lg"></i> Decline
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- A teacher's own requests --}}
    @if ($myRequests->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title-sm">My requests</h2><div class="card-sub">Recent requests and their decision</div></div>
            <ul class="list-group list-group-flush">
                @foreach ($myRequests as $r)
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            <b>{{ $r->booking_date->format('D, M j') }}</b> · {{ $r->scheduleLabel() }} · {{ $r->section }}
                            @if ($r->decision_note)<span class="cell-sub d-block">Note from the custodian: {{ $r->decision_note }}</span>@endif
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            <x-pill :variant="LabBooking::statusBadge($r->status)">{{ $r->status === 'Booked' ? 'Approved' : $r->status }}</x-pill>
                            @if ($r->status === 'Requested')
                                <form method="POST" action="{{ route('bookings.withdraw', $r) }}" data-confirm="Your request for {{ $r->booking_date->format('M j') }} will be withdrawn." data-confirm-title="Withdraw request?" data-confirm-ok="Withdraw" data-confirm-variant="warning">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-link text-danger p-0">Withdraw</button>
                                </form>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @php $overN = $stats['overstay']->count(); @endphp
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="card stat-card"><div class="stat-icon"><i class="bi bi-calendar2-week" aria-hidden="true"></i></div>
                <div><div class="stat-label">Bookings today</div><div class="stat-value">{{ $stats['today'] }}</div></div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card stat-card {{ $overN ? 'is-danger' : '' }}"><div class="stat-icon {{ $overN ? 'bg-soft-danger' : '' }}"><i class="bi bi-door-open" aria-hidden="true"></i></div>
                <div class="overflow-hidden"><div class="stat-label">Lab now</div>
                    <div class="stat-value">{{ $overN ? 'Overstay' : ($stats['in_use']->isNotEmpty() ? 'In use' : 'Free') }}</div>
                    <div class="stat-hint text-truncate">{{ $overN ? '+'.$stats['overstay']->max(fn ($o) => $o->currentOverstayMinutes()).' min past end' : ($stats['in_use']->isNotEmpty() ? $stats['in_use']->pluck('section')->join(', ') : 'No class inside') }}</div></div></div>
        </div>
        <div class="col-12 col-xl-3">
            <div class="card stat-card"><div class="stat-icon"><i class="bi bi-pc-display" aria-hidden="true"></i></div>
                <div class="flex-grow-1"><div class="stat-label">Working PCs</div><div class="stat-value">{{ $stats['working_pcs'] }}<small> / {{ $stats['total_pcs'] }}</small></div>
                    <div class="stat-hint" title="Maximum students per booking">Capacity {{ $capacity ?: 'not limited' }}</div>
                </div></div>
        </div>
    </div>

    @if ($closures->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-slash-circle text-danger"></i>
                <div><h2 class="card-title-sm">Upcoming lab closures</h2><div class="card-sub">No bookings can be made during these times</div></div>
            </div>
            <ul class="list-group list-group-flush small">
                @foreach ($closures as $c)
                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <span><b>{{ $c->closure_date->format('D, M j, Y') }}</b> · {{ $c->timeLabel() }} · {{ $c->reason }}
                            @if ($multiLab)<span class="cell-sub">· {{ $c->lab?->name ?? 'All laboratories' }}</span>@endif</span>
                        @if ($canManage)
                            <form method="POST" action="{{ route('bookings.closures.destroy', $c) }}" data-confirm="The closure on {{ $c->closure_date->format('M j') }} ({{ $c->reason }}) will be removed and the time can be booked again." data-confirm-title="Remove closure?" data-confirm-ok="Remove" data-confirm-variant="danger">
                                @csrf @method('DELETE')
                                <button class="btn btn-icon btn-soft-danger" title="Remove closure"><i class="bi bi-x-lg"></i></button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <h2 class="card-title-sm">{{ $dateObj ? $dateObj->format('l, F j, Y') : 'All dates' }}</h2>
                <div class="card-sub">{{ $bookings->total() }} booking(s)</div>
            </div>
            <x-export-menu type="lab-usage" :dated="true" label="lab usage" :from="$dateObj?->toDateString()" :to="$dateObj?->toDateString()" />
        </div>
        @php $moreActive = (int) ! empty($labFilter) + (int) ($section !== '') + (int) ! empty($status); @endphp
        <form method="GET">
            <div class="toolbar">
                <div class="input-group input-group-sm w-auto">
                    <a class="btn btn-light border" href="{{ route('bookings.index', array_merge(request()->query(), ['date' => ($dateObj ?? today())->copy()->subDay()->toDateString()])) }}" aria-label="Previous day"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                    <input type="date" name="date" value="{{ $dateObj?->toDateString() }}" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Date">
                    <a class="btn btn-light border" href="{{ route('bookings.index', array_merge(request()->query(), ['date' => ($dateObj ?? today())->copy()->addDay()->toDateString()])) }}" aria-label="Next day"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                </div>
                <div class="seg" role="group" aria-label="Range">
                    <a href="{{ route('bookings.index', array_merge(request()->query(), ['date' => today()->toDateString()])) }}" class="{{ $dateObj && $dateObj->isToday() ? 'active' : '' }}">Today</a>
                    <a href="{{ route('bookings.index', array_merge(request()->query(), ['date' => 'all'])) }}" class="{{ $date === 'all' ? 'active' : '' }}">All dates</a>
                </div>
                @if ($canManage)
                    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search section, teacher, or student" aria-label="Search bookings">
                @endif
                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#bookingFilters" aria-expanded="{{ $moreActive ? 'true' : 'false' }}" aria-controls="bookingFilters">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>More filters @if ($moreActive)<span class="filter-count">{{ $moreActive }}</span>@endif
                </button>
                <button class="btn btn-sm btn-light" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
            </div>
            <div class="collapse toolbar-more {{ $moreActive ? 'show' : '' }}" id="bookingFilters">
                <div class="toolbar">
                    <label class="small text-muted" for="f-status">Status</label>
                    <select id="f-status" name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">All</option>
                        @foreach (LabBooking::STATUSES as $s)
                            <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                        @endforeach
                        <option value="overstay" @selected($status === 'overstay')>Overstaying now</option>
                    </select>
                    <label class="small text-muted" for="f-section">Section</label>
                    <input id="f-section" name="section" value="{{ $section }}" class="form-control form-control-sm" style="max-width:160px" placeholder="e.g., 12-ICT A">
                    @if ($multiLab)
                        <label class="small text-muted" for="f-lab">Laboratory</label>
                        <select id="f-lab" name="lab" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                            <option value="">All labs</option>
                            @foreach ($labs as $l)
                                <option value="{{ $l->id }}" @selected((string) $labFilter === (string) $l->id)>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($moreActive)<a href="{{ route('bookings.index', ['date' => $date]) }}" class="small ms-auto">Clear</a>@endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-cards">
                <thead>
                <tr>
                    @if (! $dateObj)<th>Date</th>@endif
                    <th>Section</th><th>Schedule</th><th class="text-center">Students</th><th>In / Out</th><th>Status</th>
                    @if ($canManage)<th class="text-end">Actions</th>@endif
                </tr>
                </thead>
                <tbody>
                @forelse ($bookings as $b)
                    @php $over = $b->isOverstaying(); @endphp
                    <tr class="{{ $over ? 'row-overstay' : (in_array($b->status, ['Cancelled', 'Declined', 'No-show'], true) ? 'row-muted' : '') }}">
                        @if (! $dateObj)<td data-label="Date" class="text-nowrap">{{ $b->booking_date->format('M j, Y') }}</td>@endif
                        <td class="cell-primary">
                            @if ($canManage)
                                <a href="{{ route('bookings.show', $b) }}" class="fw-semibold text-decoration-none">{{ $b->section }}</a>
                            @else
                                <span class="fw-semibold">{{ $b->section }}</span>
                            @endif
                            @if ($b->series_id)<i class="bi bi-arrow-repeat text-muted" title="Weekly booking" aria-label="Weekly booking"></i>@endif
                            <div class="cell-sub">{{ $b->teacher_in_charge }}{{ $b->purpose ? ' · '.\Illuminate\Support\Str::limit($b->purpose, 36) : '' }}</div>
                            @if ($multiLab)<div class="cell-sub"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $b->labName() }}</div>@endif
                        </td>
                        <td data-label="Schedule" class="text-nowrap">{{ $b->scheduleLabel() }}</td>
                        <td data-label="Students" class="text-center">
                            <div>{{ $b->number_of_students }}@if ($canManage && $b->assigned_units_count)<span class="cell-sub"> · {{ $b->assigned_units_count }} PC(s)</span>@endif</div>
                        </td>
                        <td data-label="In / Out" class="text-nowrap">{{ $b->time_in?->format('g:i A') ?? '—' }} – {{ $b->time_out?->format('g:i A') ?? '—' }}</td>
                        <td data-label="Status">
                            <div>
                                @if ($over)
                                    <x-pill variant="overstay">OVERSTAY +{{ $b->currentOverstayMinutes() }}m</x-pill>
                                @else
                                    <x-pill :variant="LabBooking::statusBadge($b->status)">{{ $b->status }}</x-pill>
                                    @if ($b->overstay_minutes)<div class="cell-sub text-danger">+{{ $b->overstay_minutes }} min over</div>@endif
                                @endif
                            </div>
                        </td>
                        @if ($canManage)
                            <td class="text-end text-nowrap cell-actions">
                                @include('bookings._actions', ['b' => $b, 'compact' => true])
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9"><p class="empty-line text-center">No bookings {{ $dateObj ? 'on '.$dateObj->format('M j') : 'match these filters' }}.
                        @if ($user->canDo('bookings', 'create'))<a href="{{ route('bookings.create', $dateObj && $dateObj->gte(today()) ? ['date' => $dateObj->toDateString()] : []) }}">Add a booking</a>
                        @elseif ($user->canRequestBooking())<a href="{{ route('bookings.request') }}">Request the lab</a>@endif</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="card-body border-top py-2">{{ $bookings->links() }}</div>
        @endif
    </div>
    @if ($canManage)
        <p class="cell-sub mt-2"><i class="bi bi-info-circle"></i> Overstay alerts are checked whenever this page is opened; it also refreshes automatically every minute.</p>
    @endif
@endsection

@push('modals')
    @if ($canManage)
        <div class="modal fade" id="capacityModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-sm">
                <div class="modal-content">
                    <form method="POST" action="{{ route('bookings.capacity') }}">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Room capacity</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @if ($multiLab)
                                <label class="form-label">Laboratory</label>
                                <select name="lab_id" class="form-select mb-3">
                                    @foreach ($labs as $l)
                                        <option value="{{ $l->id }}" @selected($currentLab?->id === $l->id)>{{ $l->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="lab_id" value="{{ $currentLab?->id }}">
                            @endif
                            <label class="form-label">Maximum students per booking</label>
                            <input type="number" name="lab_capacity" min="1" max="500" class="form-control" value="{{ $currentLab?->capacity }}" placeholder="{{ $stats['working_pcs'] }} (Working PCs)">
                            <div class="cell-sub mt-1">Leave blank to use the number of Working computer units ({{ $stats['working_pcs'] }}).</div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-primary btn-sm">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @include('bookings._decline')

        <div class="modal fade" id="closureModal" tabindex="-1" aria-hidden="true" data-modal-form>
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <div class="modal-content">
                    <form method="POST" action="{{ route('bookings.closures.store') }}">
                        <x-modal-state id="closureModal" :action="route('bookings.closures.store')" title="Close the laboratory" />
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title">Close the laboratory</h5>
                                <div class="modal-sub">Holidays, exams, or lab maintenance. Bookings and requests are blocked during this time.</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="closure_date" class="form-control @error('closure_date', 'closure') is-invalid @enderror" value="{{ $isOldC ? old('closure_date') : today()->toDateString() }}" required>
                                    <x-field-error name="closure_date" bag="closure" />
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label">Laboratory</label>
                                    <select name="lab_id" class="form-select" data-default="">
                                        <option value="">All laboratories</option>
                                        @foreach ($labs as $l)
                                            <option value="{{ $l->id }}" @selected($isOldC && old('lab_id') == $l->id)>{{ $l->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">From <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="time" name="start_time" class="form-control" value="{{ $isOldC ? old('start_time') : '' }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">To <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="time" name="end_time" class="form-control @error('end_time', 'closure') is-invalid @enderror" value="{{ $isOldC ? old('end_time') : '' }}">
                                    <x-field-error name="end_time" bag="closure" />
                                </div>
                                <div class="col-12 cell-sub" style="margin-top:.25rem">Leave the times blank to close the whole day.</div>
                                <div class="col-12">
                                    <label class="form-label">Reason</label>
                                    <input name="reason" class="form-control @error('reason', 'closure') is-invalid @enderror" value="{{ $isOldC ? old('reason') : '' }}" maxlength="150" required placeholder="e.g., Bonifacio Day (holiday)">
                                    <x-field-error name="reason" bag="closure" />
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-primary btn-sm px-3">Save closure</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endpush
