@extends('layouts.app')
@section('title', 'Class List · '.$section->name)

@php
    $seated = $section->students->whereNotNull('equipment_id')->count();
    $total = $section->students->count();
@endphp

@section('content')
    <x-page-header :title="'Class list · '.$section->name" :back="route('sections.index')" back-label="Class lists">
        <x-slot:meta>
            @if ($section->subject)<span><i class="bi bi-book me-1" aria-hidden="true"></i>{{ $section->subject }}</span>@endif
            @if ($section->teacher)<span><i class="bi bi-person me-1" aria-hidden="true"></i>{{ $section->teacher }}</span>@endif
            @if ($section->creator)<span class="cell-sub">Made by {{ $section->creator->is(auth()->user()) ? 'you' : $section->creator->name }}</span>@endif
        </x-slot:meta>
        @if ($canEdit)
            <a href="{{ route('sections.edit', $section) }}" class="btn btn-light btn-sm act-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
        @endif
        @if ($canManage)
            <a href="{{ route('bookings.create', ['section' => $section->name]) }}" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>New booking</a>
        @elseif (auth()->user()->canRequestBooking())
            <a href="{{ route('bookings.request') }}" class="btn btn-primary btn-sm"><i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Request the lab</a>
        @endif
    </x-page-header>

    <div class="card lab-status mb-3">
        <div class="lab-status-item">
            <i class="bi bi-people lab-status-icon" aria-hidden="true"></i>
            <div><div class="lab-status-label">Students</div><div class="lab-status-value">{{ $total }}</div></div>
        </div>
        <div class="lab-status-item">
            <span class="status-dot {{ $total && $seated === $total ? 'is-free' : 'is-busy' }}" aria-hidden="true"></span>
            <div>
                <div class="lab-status-label">Seat plan</div>
                <div class="lab-status-value">{{ $seated }}<small> / {{ $total }}</small></div>
                <div class="lab-status-hint">{{ $total && $seated === $total ? 'Everyone has a computer' : 'students have a computer' }}</div>
            </div>
        </div>
        <div class="lab-status-item">
            <i class="bi bi-book lab-status-icon" aria-hidden="true"></i>
            <div class="min-w-0"><div class="lab-status-label">Subject</div><div class="lab-status-value text-truncate">{{ $section->subject ?: '—' }}</div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title-sm">Students and seat plan</h2>
            <div class="card-sub">Where each student sits for the whole class</div>
        </div>
        @if ($section->students->isEmpty())
            <div class="empty-state"><i class="bi bi-people" aria-hidden="true"></i><p>No students on this class list yet.</p></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-centered">
                    <thead><tr><th style="width:64px">#</th><th>Student name</th><th>Usual computer</th></tr></thead>
                    <tbody>
                    @foreach ($section->students as $st)
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td>{{ $st->name }}</td>
                            <td>
                                @if ($st->equipment)
                                    <span class="fw-semibold">{{ $st->equipment->property_no }}</span>
                                    @if ($st->equipment->location)<span class="cell-sub">{{ $st->equipment->location }}</span>@endif
                                    @if ($st->equipment->status !== 'Working')<span class="cell-sub text-warning">{{ $st->equipment->status }}</span>@endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
