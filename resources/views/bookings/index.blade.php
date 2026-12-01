@extends('layouts.app')
@section('title', $canManage ? 'Lab Booking' : 'Lab Schedule')

@php
    use App\Models\LabBooking;
    $user = auth()->user();
    $multiLab = $labs->where('is_active', true)->count() > 1;
    $isOldC = old('_modal') === 'closureModal';

    // Sub-tabs: staff manage requests and closures; teachers follow their own requests.
    $tabs = ['schedule' => ['Schedule', 'bi-calendar3', null]];
    if ($canManage) {
        $tabs['requests'] = ['Requests', 'bi-inbox', $pendingRequests->count()];
        $tabs['closures'] = ['Closures', 'bi-slash-circle', $closures->count()];
    } elseif ($user->canRequestBooking()) {
        $tabs['mine'] = ['My requests', 'bi-send', $myRequests->where('status', 'Requested')->count()];
    }
    $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'schedule';
    $keep = array_filter(request()->only(['date', 'lab']));
    $tabUrl = fn ($key) => route('bookings.index', $key === 'schedule' ? $keep : ['tab' => $key] + $keep);
@endphp

{{-- Only the live schedule needs to refresh itself (overstay alerts); forms on other tabs should not reload. --}}
@if ($tab === 'schedule')
    @section('autorefresh', '60')
@endif

@section('content')
    <x-page-header :title="$canManage ? 'Lab booking' : 'Lab schedule'" :subtitle="$canManage ? 'Bookings and walk-ins in the laboratory' : 'When the laboratory is in use'">
        @if ($canManage)
            <div class="dropdown">
                <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Lab settings"><i class="bi bi-gear" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('sections.index') }}"><i class="bi bi-people me-2" aria-hidden="true"></i>Class lists</a></li>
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

    {{-- Overstay is urgent, so it shows on every tab. --}}
    @if ($canManage && $stats['overstay']->isNotEmpty())
        <div class="alert alert-overstay d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-alarm-fill fs-5" aria-hidden="true"></i>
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

    @if (count($tabs) > 1)
        <nav class="subtabs" aria-label="Lab booking sections">
            @foreach ($tabs as $key => [$label, $icon, $count])
                <a href="{{ $tabUrl($key) }}" class="{{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                    <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}
                    @if ($count)
                        <span class="tab-count {{ in_array($key, ['requests', 'mine'], true) ? 'is-attention' : '' }}">{{ $count }}<span class="visually-hidden"> {{ $key === 'closures' ? 'upcoming' : 'pending' }}</span></span>
                    @endif
                </a>
            @endforeach
        </nav>
    @endif

    {{-- ================= Schedule ================= --}}
    @if ($tab === 'schedule')
        @php
            $overN = $stats['overstay']->count();
            $inUse = $stats['in_use']->isNotEmpty();
            $dayClosures = $dateObj ? $closures->filter(fn ($c) => $c->closure_date->isSameDay($dateObj)) : collect();
        @endphp

        {{-- One compact status bar instead of three large cards --}}
        <div class="card lab-status mb-3">
            <div class="lab-status-item">
                <span class="status-dot {{ $overN ? 'is-danger' : ($inUse ? 'is-busy' : 'is-free') }}" aria-hidden="true"></span>
                <div class="min-w-0">
                    <div class="lab-status-label">Lab now</div>
                    <div class="lab-status-value {{ $overN ? 'text-danger' : '' }}">{{ $overN ? 'Overstay' : ($inUse ? 'In use' : 'Free') }}</div>
                    <div class="lab-status-hint text-truncate">{{ $overN ? '+'.$stats['overstay']->max(fn ($o) => $o->currentOverstayMinutes()).' min past end' : ($inUse ? $stats['in_use']->pluck('section')->join(', ') : 'No class inside') }}</div>
                </div>
            </div>
            <div class="lab-status-item">
                <i class="bi bi-calendar2-week lab-status-icon" aria-hidden="true"></i>
                <div>
                    <div class="lab-status-label">Bookings today</div>
                    <div class="lab-status-value">{{ $stats['today'] }}</div>
                </div>
            </div>
            <div class="lab-status-item">
                <i class="bi bi-pc-display lab-status-icon" aria-hidden="true"></i>
                <div>
                    <div class="lab-status-label">Working PCs</div>
                    <div class="lab-status-value">{{ $stats['working_pcs'] }}<small> / {{ $stats['total_pcs'] }}</small></div>
                    <div class="lab-status-hint" title="Maximum students per booking">Capacity {{ $capacity ?: 'not limited' }}</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div>
                    <h2 class="card-title-sm">{{ $dateObj ? $dateObj->format('l, F j, Y') : 'All dates' }}</h2>
                    <div class="card-sub">{{ $bookings->total() }} booking(s)</div>
                </div>
                <x-export-menu type="lab-usage" :dated="true" label="lab usage" :from="$dateObj?->toDateString()" :to="$dateObj?->toDateString()" />
            </div>

            @foreach ($dayClosures as $c)
                <div class="day-closure"><i class="bi bi-slash-circle" aria-hidden="true"></i>
                    <span><b>Lab closed</b> · {{ $c->timeLabel() }} · {{ $c->reason }}@if ($multiLab) · {{ $c->lab?->name ?? 'All laboratories' }}@endif</span>
                </div>
            @endforeach

            @php $moreActive = (int) ! empty($labFilter) + (int) ($section !== '') + (int) ! empty($status); @endphp
            <form method="GET">
                <x-keep-per-page />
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
                    @else
                        <input type="search" name="section" value="{{ $section }}" class="form-control form-control-sm search" placeholder="Find your section, e.g., 12-ICT A" aria-label="Filter by section">
                    @endif
                    <button type="submit" class="visually-hidden" tabindex="-1">Search</button>
                    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Status">
                        <option value="">All statuses</option>
                        @foreach (LabBooking::STATUSES as $s)
                            <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                        @endforeach
                        <option value="overstay" @selected($status === 'overstay')>Overstaying now</option>
                    </select>
                    @if ($multiLab)
                        <select name="lab" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Laboratory">
                            <option value="">All labs</option>
                            @foreach ($labs as $l)
                                <option value="{{ $l->id }}" @selected((string) $labFilter === (string) $l->id)>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($moreActive)<a href="{{ route('bookings.index', ['date' => $date]) }}" class="small">Clear</a>@endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-cards">
                    <thead>
                    <tr>
                        @if (! $dateObj)<th>Date</th>@endif
                        <th>Section</th><th>Schedule</th><th class="text-center">Students</th><th>In / Out</th><th>Status</th>
                        @if ($canManage)<th class="text-center">Actions</th>@endif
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
                                <td class="text-center text-nowrap cell-actions">
                                    @include('bookings._actions', ['b' => $b, 'compact' => true])
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="9">
                            <div class="empty-state">
                                <i class="bi bi-calendar-x" aria-hidden="true"></i>
                                <p>No bookings {{ $dateObj ? 'on '.$dateObj->format('M j') : 'match these filters' }}.</p>
                                @if ($user->canDo('bookings', 'create'))<a class="btn btn-sm btn-soft-primary" href="{{ route('bookings.create', $dateObj && $dateObj->gte(today()) ? ['date' => $dateObj->toDateString()] : []) }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add a booking</a>
                                @elseif ($user->canRequestBooking())<a class="btn btn-sm btn-soft-primary" href="{{ route('bookings.request') }}">Request the lab</a>@endif
                            </div>
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <x-table-foot :rows="$bookings" />
        </div>
        @if ($canManage)
            <p class="cell-sub mt-2"><i class="bi bi-info-circle" aria-hidden="true"></i> This page refreshes every minute to catch overstays.</p>
        @endif
    @endif

    {{-- ================= Requests (staff) ================= --}}
    @if ($tab === 'requests')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title-sm">Waiting for your decision</h2>
                <div class="card-sub">Approve to reserve the slot, or decline with a reason. The teacher is notified either way.</div>
            </div>
            @if ($pendingRequests->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <p>No requests to review. New teacher requests will appear here.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-cards">
                        <thead><tr><th>Date</th><th>Time</th><th>Section</th><th>Teacher</th><th>Purpose</th><th class="text-center">Students</th><th class="text-center">Actions</th></tr></thead>
                        <tbody>
                        @foreach ($pendingRequests as $r)
                            <tr>
                                <td class="text-nowrap fw-semibold cell-primary">{{ $r->booking_date->format('D, M j') }}@if ($multiLab)<div class="cell-sub">{{ $r->labName() }}</div>@endif</td>
                                <td data-label="Time" class="text-nowrap">{{ $r->scheduleLabel() }}</td>
                                <td data-label="Section">{{ $r->section }}</td>
                                <td data-label="Teacher">{{ $r->requester?->name ?? $r->teacher_in_charge }}</td>
                                <td data-label="Purpose" class="small" style="max-width:240px"><div>{{ $r->purpose }}@if ($r->remarks)<div class="cell-sub">{{ $r->remarks }}</div>@endif</div></td>
                                <td data-label="Students" class="text-center">{{ $r->number_of_students }}</td>
                                <td class="text-center cell-actions">
                                    @include('bookings._actions', ['b' => $r, 'compact' => true])
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- ================= Closures (staff) ================= --}}
    @if ($tab === 'closures')
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div>
                    <h2 class="card-title-sm">Upcoming lab closures</h2>
                    <div class="card-sub">Holidays, exams, or maintenance. No bookings or requests can be made during these times.</div>
                </div>
                <button class="btn btn-sm btn-soft-primary" data-bs-toggle="modal" data-bs-target="#closureModal"
                        data-action="{{ route('bookings.closures.store') }}" data-method="POST"
                        data-fill="{{ json_encode(['closure_date' => ($dateObj ?? today())->toDateString()]) }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Close the lab</button>
            </div>
            @if ($closures->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-calendar-check" aria-hidden="true"></i>
                    <p>No closures scheduled. The lab is open for booking.</p>
                </div>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($closures as $c)
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-3 closure-row">
                            <div class="closure-date" aria-hidden="true">
                                <span>{{ $c->closure_date->format('M') }}</span><b>{{ $c->closure_date->format('j') }}</b>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">{{ $c->reason }}</div>
                                <div class="cell-sub">{{ $c->closure_date->format('l, F j, Y') }} · {{ $c->timeLabel() }}@if ($multiLab) · {{ $c->lab?->name ?? 'All laboratories' }}@endif</div>
                            </div>
                            <form method="POST" action="{{ route('bookings.closures.destroy', $c) }}" data-confirm="The closure on {{ $c->closure_date->format('M j') }} ({{ $c->reason }}) will be removed and the time can be booked again." data-confirm-title="Remove closure?" data-confirm-ok="Remove" data-confirm-variant="danger">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-light text-danger" aria-label="Remove closure on {{ $c->closure_date->format('M j') }}"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- ================= My requests (teachers) ================= --}}
    @if ($tab === 'mine')
        <div class="card">
            <div class="card-header"><h2 class="card-title-sm">My requests</h2><div class="card-sub">Your requests from the last two weeks and their decision</div></div>
            @if ($myRequests->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-send" aria-hidden="true"></i>
                    <p>You have no recent requests.</p>
                    <a class="btn btn-sm btn-soft-primary" href="{{ route('bookings.request') }}">Request the lab</a>
                </div>
            @else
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
            @endif
        </div>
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
