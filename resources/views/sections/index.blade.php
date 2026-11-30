@extends('layouts.app')
@section('title', 'Class Lists')

@section('content')
    <x-page-header title="Class lists"
                   :subtitle="$canManage ? 'Each section\'s subject, teacher, and seat plan. Choosing a section in a new booking fills it all in.' : 'The students of each section and where they sit in the laboratory.'">
        @if ($canManage)
            <a href="{{ route('bookings.index') }}" class="btn btn-light btn-sm act-secondary"><i class="bi bi-calendar2-week me-1" aria-hidden="true"></i>Lab booking</a>
        @elseif (auth()->user()->canRequestBooking())
            <a href="{{ route('bookings.request') }}" class="btn btn-light btn-sm act-secondary"><i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Request the lab</a>
        @endif
        @if (auth()->user()->canCreateClassLists())
            <a href="{{ route('sections.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New class list</a>
        @endif
    </x-page-header>

    <div class="card">
        <form method="GET" class="toolbar">
            <x-keep-per-page />
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search section, subject, teacher, or student" aria-label="Search class lists">
            <button type="submit" class="visually-hidden" tabindex="-1">Search</button>
            @if (auth()->user()->isTeacher())
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="mine" value="1" id="mineClasses" @checked($mine) onchange="this.form.submit()">
                    <label class="form-check-label small" for="mineClasses">My classes</label>
                </div>
            @endif
            <div class="ms-auto cell-sub">{{ $sections->total() }} class list(s)</div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover table-cards">
                <thead><tr><th>Section</th><th>Subject</th><th>Teacher</th><th class="text-center">Students</th><th>Seat plan</th><th class="text-center">Actions</th></tr></thead>
                <tbody>
                @forelse ($sections as $s)
                    <tr>
                        <td class="cell-primary">
                            <a href="{{ route('sections.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->name }}</a>
                            @if (! $canManage && $s->created_by === auth()->id())<x-pill variant="brand" class="pill-plain ms-1">Yours</x-pill>@endif
                            <div class="cell-sub text-truncate" style="max-width:260px">{{ \Illuminate\Support\Str::limit($s->students->pluck('name')->join(', '), 70) }}</div>
                        </td>
                        <td data-label="Subject">{{ $s->subject ?: '—' }}</td>
                        <td data-label="Teacher">{{ $s->teacher ?: '—' }}</td>
                        <td data-label="Students" class="text-center"><x-pill variant="brand" class="pill-plain">{{ $s->students_count }}</x-pill></td>
                        <td data-label="Seat plan" class="text-nowrap">
                            @if (! $s->students_count) —
                            @elseif ($s->seated_count === $s->students_count)<span class="text-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>All seated</span>
                            @else <span class="cell-sub">{{ $s->seated_count }} of {{ $s->students_count }} have a PC</span>
                            @endif
                        </td>
                        @php
                            $canEdit = $s->canBeEditedBy(auth()->user());
                            $notYours = 'only the person who made it (or the laboratory custodian) can change it';
                        @endphp
                        <td class="text-center text-nowrap cell-actions">
                            <x-row-actions :label="$s->name" :actions="[
                                ['icon' => 'bi-calendar-plus', 'label' => 'New booking for this section', 'variant' => 'success', 'show' => $canManage, 'href' => route('bookings.create', ['section' => $s->name])],
                                ['icon' => 'bi-pencil', 'label' => 'Edit class list and seat plan', 'variant' => 'primary', 'enabled' => $canEdit, 'reason' => $notYours, 'href' => route('sections.edit', $s)],
                                ['icon' => 'bi-trash', 'label' => 'Delete', 'variant' => 'danger', 'enabled' => $canEdit, 'reason' => $notYours,
                                 'form' => route('sections.destroy', $s), 'method' => 'DELETE', 'confirm' => ['data-confirm' => 'The class list of '.$s->name.' will be deleted. Past bookings keep their student names.', 'data-confirm-title' => 'Delete class list?', 'data-confirm-ok' => 'Delete', 'data-confirm-variant' => 'danger']],
                            ]" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">
                        <div class="empty-state">
                            <i class="bi bi-people" aria-hidden="true"></i>
                            @if ($canManage)
                                <p>No class lists yet. Add one so bookings fill themselves in.</p>
                                <a href="{{ route('sections.create') }}" class="btn btn-sm btn-soft-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New class list</a>
                            @else
                                <p>{{ $mine ? 'You have no class lists yet.' : 'No class lists yet.' }} Make one for your section and its seat plan.</p>
                                <a href="{{ route('sections.create') }}" class="btn btn-sm btn-soft-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New class list</a>
                            @endif
                        </div>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-foot :rows="$sections" />
    </div>
@endsection
