@extends('layouts.app')
@section('title', 'Class Lists')

@php $isOld = old('_modal') === 'sectionModal'; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Class Lists</h1>
            <p class="lt-page-sub">Save the students of each section once, then fill a booking with one click. Names stay spelled the same, so "Last used by" stays accurate.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('bookings.index') }}" class="btn btn-light btn-sm"><i class="bi bi-calendar2-week me-1"></i>Lab Booking</a>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sectionModal"
                    data-action="{{ route('sections.store') }}" data-method="POST" data-title="Add Class List" data-submit="Save Class List">
                <i class="bi bi-plus-lg me-1"></i>Add Class List
            </button>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search section, teacher, student…" aria-label="Search class lists">
            <button class="btn btn-sm btn-light" aria-label="Search"><i class="bi bi-search"></i></button>
            <div class="ms-auto cell-sub">{{ $sections->total() }} class list(s)</div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Section</th><th>Teacher</th><th class="text-center">Students</th><th>Names</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($sections as $s)
                    <tr>
                        <td class="fw-semibold">{{ $s->name }}</td>
                        <td>{{ $s->teacher ?: '—' }}</td>
                        <td class="text-center"><x-pill variant="brand" class="pill-plain">{{ $s->students_count }}</x-pill></td>
                        <td class="small text-muted" style="max-width:420px">{{ \Illuminate\Support\Str::limit($s->students->pluck('name')->join(', '), 140) ?: '—' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('bookings.create') }}?section={{ urlencode($s->name) }}" class="btn btn-icon btn-soft-success" title="New booking for this section"><i class="bi bi-calendar-plus"></i></a>
                            <button class="btn btn-icon btn-soft-primary" title="Edit" data-bs-toggle="modal" data-bs-target="#sectionModal"
                                    data-action="{{ route('sections.update', $s) }}" data-method="PUT" data-title="Edit Class List" data-submit="Save Changes"
                                    data-fill="{{ json_encode(['name' => $s->name, 'teacher' => $s->teacher, 'students' => $s->students->pluck('name')->join("\n")]) }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" action="{{ route('sections.destroy', $s) }}" class="d-inline" data-confirm="The class list of {{ $s->name }} will be deleted. Past bookings keep their student names." data-confirm-title="Delete class list?" data-confirm-ok="Delete" data-confirm-variant="danger">
                                @csrf @method('DELETE')
                                <button class="btn btn-icon btn-soft-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="bi bi-people"></i>No class lists yet. Add one to fill bookings faster.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($sections->hasPages())
            <div class="card-body border-top py-2">{{ $sections->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="sectionModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="{{ route('sections.store') }}">
                    <x-modal-state id="sectionModal" :action="route('sections.store')" title="Add Class List" />
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Add Class List</h5>
                            <div class="modal-sub">One student name per line. You can paste from a spreadsheet.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label">Section</label>
                                <input name="name" class="form-control @error('name', 'section') is-invalid @enderror" value="{{ $isOld ? old('name') : '' }}" placeholder="e.g., 12-ICT A" maxlength="50" required>
                                <x-field-error name="name" bag="section" />
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Usual teacher <span class="text-muted fw-normal">(optional)</span></label>
                                <input name="teacher" class="form-control" value="{{ $isOld ? old('teacher') : '' }}" placeholder="e.g., Ms. Cruz" maxlength="100">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Student names</label>
                                <textarea name="students" rows="12" class="form-control font-monospace" style="font-size:.82rem" placeholder="Dela Cruz, Juan&#10;Santos, Ana&#10;…">{{ $isOld ? old('students') : '' }}</textarea>
                                <div class="cell-sub mt-1">Blank lines and repeated names are removed automatically.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-3">Save Class List</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endpush
