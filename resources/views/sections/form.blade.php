@extends('layouts.app')
@section('title', $section->exists ? 'Edit Class List' : 'New Class List')

@php
    // Rows: old input after a validation error, else the saved seat plan.
    $rows = old('students') !== null && is_array(old('students'))
        ? collect(old('students'))->map(fn ($s) => ['name' => $s['name'] ?? '', 'equipment_id' => $s['equipment_id'] ?? null])
        : $section->students->map(fn ($s) => ['name' => $s->name, 'equipment_id' => $s->equipment_id]);
    $rows = $rows->values();
    $multiLab = $labs->count() > 1;
    $unitOptions = function ($selected = null) use ($units) {
        $html = '<option value="">— no PC yet —</option>';
        foreach ($units as $u) {
            $label = e($u->property_no.($u->location ? ' · '.$u->location : '').($u->status !== 'Working' ? ' ('.$u->status.')' : ''));
            $html .= '<option value="'.$u->id.'" data-lab="'.$u->lab_key.'"'.((string) $selected === (string) $u->id ? ' selected' : '').'>'.$label.'</option>';
        }
        return $html;
    };
@endphp

@section('content')
    <x-page-header :title="$section->exists ? 'Edit class list · '.$section->name : 'New class list'"
                   subtitle="The section, its subject, and where each student sits. Choosing this section in a booking fills everything in."
                   :back="route('sections.index')" back-label="Class lists" />

    <form method="POST" action="{{ $section->exists ? route('sections.update', $section) : route('sections.store') }}" class="lt-form" novalidate>
        @csrf
        @if ($section->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h2 class="card-title-sm">Class details</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="s-name">Section <span class="text-danger">*</span></label>
                                <input id="s-name" name="name" class="form-control @error('name', 'section') is-invalid @enderror" value="{{ old('name', $section->name) }}" placeholder="e.g., 12-ICT A" maxlength="50" required>
                                <x-field-error name="name" bag="section" />
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="s-subject">Subject <span class="text-muted fw-normal">(optional)</span></label>
                                <input id="s-subject" name="subject" class="form-control @error('subject', 'section') is-invalid @enderror" value="{{ old('subject', $section->subject) }}" placeholder="e.g., Computer Programming 2" maxlength="150">
                                <div class="cell-sub mt-1">Fills the booking's <b>Purpose</b>.</div>
                                <x-field-error name="subject" bag="section" />
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="s-teacher">Usual teacher <span class="text-muted fw-normal">(optional)</span></label>
                                <input id="s-teacher" name="teacher" class="form-control" list="teacherAccounts" autocomplete="off" value="{{ old('teacher', $section->teacher) }}" placeholder="Choose an account or type a name" maxlength="100">
                                <datalist id="teacherAccounts">
                                    @foreach ($teachers as $t)
                                        <option value="{{ $t->name }}">{{ $t->isTeacher() ? 'Teacher' : ($t->role === 'admin' ? 'Administrator' : 'Custodian') }}</option>
                                    @endforeach
                                </datalist>
                                <div class="cell-sub mt-1">Fills the booking's <b>Teacher in charge</b>.</div>
                            </div>
                            @if ($multiLab)
                                <div class="col-12">
                                    <label class="form-label" for="lab-select">Laboratory</label>
                                    <select id="lab-select" class="form-select" data-capacities="{}">
                                        @foreach ($labs as $l)
                                            <option value="{{ $l->id }}">{{ $l->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="cell-sub mt-1">Shows the computers of this laboratory in the seat plan.</div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="card-title-sm">Students and seat plan <span class="badge bg-primary rounded-pill ms-1"><span id="student-count">0</span></span></h2>
                            <div class="card-sub">Where each student sits for the whole class. Seats are copied into every booking of this section.</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-soft-secondary" id="auto-assign" title="Give free Working PCs to students without one, in order"><i class="bi bi-magic me-1" aria-hidden="true"></i>Auto-assign PCs</button>
                            <button type="button" class="btn btn-sm btn-soft-primary" id="add-student"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add student</button>
                        </div>
                    </div>
                    <div class="card-body">
                        @error('seats', 'section')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror

                        <div class="row g-2 small text-muted fw-semibold mb-1 d-none d-sm-flex">
                            <div class="col-auto" style="width:34px">#</div>
                            <div class="col">Student name</div>
                            <div class="col-sm-4">Usual computer</div>
                            <div class="col-auto" style="width:40px"></div>
                        </div>
                        <div id="student-list" data-capacity="0" data-next-index="{{ $rows->count() }}">
                            @foreach ($rows as $i => $s)
                                <div class="row g-2 align-items-center mb-2 student-row">
                                    <div class="col-auto text-muted small row-num" style="width:34px">{{ $i + 1 }}</div>
                                    <div class="col"><input type="text" name="students[{{ $i }}][name]" value="{{ $s['name'] }}" class="form-control form-control-sm" placeholder="Full name" maxlength="100" aria-label="Student {{ $i + 1 }} name"></div>
                                    <div class="col-sm-4"><select name="students[{{ $i }}][equipment_id]" class="form-select form-select-sm unit-select" aria-label="Student {{ $i + 1 }} computer">{!! $unitOptions($s['equipment_id']) !!}</select></div>
                                    <div class="col-auto" style="width:40px"><button type="button" class="btn btn-icon btn-soft-danger" data-remove-student aria-label="Remove student" data-tip="Remove"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
                                </div>
                            @endforeach
                        </div>

                        <details class="mt-3" @if ($rows->isEmpty()) open @endif>
                            <summary class="small text-primary">Paste a list of names</summary>
                            <textarea id="bulk-names" rows="5" class="form-control form-control-sm mt-2" placeholder="One name per line, e.g. copied from a spreadsheet"></textarea>
                            <button type="button" id="bulk-add" class="btn btn-sm btn-soft-primary mt-2">Add names</button>
                        </details>
                        <div class="cell-sub mt-3"><i class="bi bi-info-circle" aria-hidden="true"></i> Only Working computers can be chosen, and each computer belongs to one student. Blank rows and repeated names are skipped when saving.</div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ route('sections.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary px-4"><i class="bi bi-save me-1" aria-hidden="true"></i>{{ $section->exists ? 'Save changes' : 'Save class list' }}</button>
                </div>
            </div>
        </div>
    </form>

    <template id="student-row-template">
        <div class="row g-2 align-items-center mb-2 student-row">
            <div class="col-auto text-muted small row-num" style="width:34px"></div>
            <div class="col"><input type="text" name="students[__INDEX__][name]" class="form-control form-control-sm" placeholder="Full name" maxlength="100" aria-label="Student name"></div>
            <div class="col-sm-4"><select name="students[__INDEX__][equipment_id]" class="form-select form-select-sm unit-select" aria-label="Usual computer">{!! $unitOptions() !!}</select></div>
            <div class="col-auto" style="width:40px"><button type="button" class="btn btn-icon btn-soft-danger" data-remove-student aria-label="Remove student"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
        </div>
    </template>
@endsection
