@extends('layouts.app')
@section('title', 'Booking · '.$booking->section)

@php use App\Models\LabBooking; @endphp

@section('content')
    <a href="{{ route('bookings.index', ['date' => $booking->booking_date->toDateString()]) }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Back to bookings</a>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mt-2 mb-3">
        <div>
            <h1 class="lt-page-title">{{ $booking->section }} · {{ $booking->booking_date->format('M j, Y') }}</h1>
            <div class="text-muted d-flex flex-wrap align-items-center gap-2">
                <span>{{ $booking->scheduleLabel() }} · {{ $booking->teacher_in_charge }}</span>
                @if ($booking->isOverstaying())
                    <x-pill variant="overstay">OVERSTAY +{{ $booking->currentOverstayMinutes() }} min</x-pill>
                @else
                    <x-pill :variant="LabBooking::statusBadge($booking->status)">{{ $booking->status }}</x-pill>
                @endif
                @if ($booking->series_id)<x-pill variant="brand" class="pill-plain"><i class="bi bi-arrow-repeat"></i> Weekly ({{ $seriesCount }} sessions)</x-pill>@endif
            </div>
        </div>
        @if ($canManage)
            <div class="d-flex gap-2 align-items-center">
                @include('bookings._actions', ['b' => $booking])
            </div>
        @endif
    </div>

    @if ($booking->status === 'Booked' && ! $booking->booking_date->isToday() && $canManage)
        <div class="alert alert-info py-2 small"><i class="bi bi-info-circle me-1"></i>Time In becomes available on the booking date.</div>
    @endif
    @if ($booking->status === 'Booked' && $booking->students->isEmpty() && $canManage)
        <div class="alert alert-warning py-2 small"><i class="bi bi-person-plus me-1"></i>This booking came from a teacher's request. <a href="{{ route('bookings.edit', $booking) }}">Add the student names</a> (or load the class list) so the system can show who used each PC.</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title-sm">Session record</h2></div>
                <div class="card-body">
                    <dl class="dl-grid mb-0">
                        <dt>Laboratory</dt><dd>{{ $booking->labName() }}</dd>
                        <dt>Section</dt><dd class="fw-semibold">{{ $booking->section }}</dd>
                        <dt>Teacher in charge</dt><dd>{{ $booking->teacher_in_charge }}</dd>
                        <dt>Purpose</dt><dd>{{ $booking->purpose ?: '—' }}</dd>
                        <dt>Date</dt><dd>{{ $booking->booking_date->format('l, F j, Y') }}</dd>
                        <dt>Scheduled</dt><dd>{{ $booking->scheduleLabel() }}</dd>
                        <dt>No. of students</dt><dd>{{ $booking->number_of_students }}</dd>
                        <dt>Time In</dt><dd>{{ $booking->time_in?->format('g:i A') ?? '—' }}</dd>
                        <dt>Time Out</dt><dd>{{ $booking->time_out?->format('g:i A') ?? '—' }}</dd>
                        @if ($booking->durationMinutes() !== null)
                            <dt>Time used</dt><dd>{{ intdiv($booking->durationMinutes(), 60) }}h {{ $booking->durationMinutes() % 60 }}m</dd>
                        @endif
                        <dt>Overstay</dt>
                        <dd>
                            @if ($booking->isOverstaying())
                                <span class="text-danger fw-semibold">+{{ $booking->currentOverstayMinutes() }} min (still in use)</span>
                            @elseif ($booking->overstay_minutes !== null)
                                {!! $booking->overstay_minutes > 0 ? '<span class="text-danger fw-semibold">'.$booking->overstay_minutes.' min</span>' : 'On time (0 min)' !!}
                            @else
                                —
                            @endif
                        </dd>
                        <dt>Status</dt><dd>{{ $booking->status }}</dd>
                        <dt>Remarks</dt><dd style="white-space: pre-line">{{ $booking->remarks ?: '—' }}</dd>
                        @if ($booking->requester)
                            <dt>Requested by</dt><dd>{{ $booking->requester->name }} <span class="cell-sub">{{ $booking->created_at->format('M j, g:i A') }}</span></dd>
                        @endif
                        @if ($booking->decider)
                            <dt>{{ $booking->status === 'Declined' ? 'Declined by' : 'Approved by' }}</dt><dd>{{ $booking->decider->name }}@if ($booking->decision_note)<div class="cell-sub">{{ $booking->decision_note }}</div>@endif</dd>
                        @endif
                        <dt>Recorded by</dt><dd>{{ $booking->recorder?->name ?? '—' }} <span class="cell-sub">{{ $booking->created_at->format('M j, g:i A') }}</span></dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title-sm">Students ({{ $booking->number_of_students }})</h2>
                    <div class="card-sub">With the computer unit each student used, if assigned</div>
                </div>
                @if ($canManage)
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>#</th><th>Student name</th><th>Computer unit</th></tr></thead>
                            <tbody>
                            @forelse ($booking->students as $s)
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>{{ $s->student_name }}</td>
                                    <td>
                                        @if ($s->equipment)
                                            <a href="{{ route('equipment.show', $s->equipment) }}">{{ $s->equipment->property_no }}</a>
                                            <span class="cell-sub">{{ $s->equipment->location }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No student names yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body text-muted small">Student names are visible to the laboratory custodian only.</div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if ($canManage)
        @include('bookings._decline')
    @endif
@endpush
