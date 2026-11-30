@extends('layouts.app')
@section('title', $booking->exists ? 'Edit Booking' : 'New Booking')

@php
    // Student rows: old input after a validation error, else the saved students.
    $students = old('students') !== null
        ? collect(old('students'))->map(fn ($s) => ['name' => $s['name'] ?? '', 'equipment_id' => $s['equipment_id'] ?? null])
        : $booking->students?->map(fn ($s) => ['name' => $s->student_name, 'equipment_id' => $s->equipment_id]) ?? collect();
    $students = $students->values();
    $currentLab = (string) old('lab_id', $booking->lab_id ?? $labs->first()?->id);
    $unitOptions = function ($selected = null) use ($units) {
        $html = '<option value="">— no PC —</option>';
        foreach ($units as $u) {
            $label = e($u->property_no.($u->location ? ' · '.$u->location : '').($u->status !== 'Working' ? ' ('.$u->status.')' : '').($u->has_open_issue ? ' ⚠ open issue' : ''));
            $html .= '<option value="'.$u->id.'" data-lab="'.$u->lab_key.'"'.((string) $selected === (string) $u->id ? ' selected' : '').'>'.$label.'</option>';
        }
        return $html;
    };
    $repeat = (bool) old('repeat_weekly');
@endphp

@section('content')
    <x-page-header :title="$booking->exists ? 'Edit booking' : 'New booking'"
                   subtitle="Who is using the laboratory, and when. Students are counted automatically."
                   :back="$booking->exists ? route('bookings.show', $booking) : route('bookings.index')"
                   :back-label="$booking->exists ? 'Booking' : 'Lab booking'" />

    @error('start_time')
        <div class="alert alert-danger py-2"><i class="bi bi-calendar-x me-1"></i><strong>Booking conflict:</strong> {{ $message }} Choose another time.</div>
    @enderror

    <form method="POST" action="{{ $booking->exists ? route('bookings.update', $booking) : route('bookings.store') }}" class="lt-form" novalidate>
        @csrf
        @if ($booking->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title-sm">Session details</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12" @if ($labs->count() < 2) hidden @endif>
                                <label class="form-label" for="lab-select">Laboratory <span class="text-danger">*</span></label>
                                <select name="lab_id" id="lab-select" class="form-select @error('lab_id') is-invalid @enderror" data-capacities="{{ json_encode($capacities) }}">
                                    @foreach ($labs as $l)
                                        <option value="{{ $l->id }}" @selected($currentLab === (string) $l->id)>{{ $l->name }}{{ $l->room ? ' · '.$l->room : '' }}</option>
                                    @endforeach
                                </select>
                                @error('lab_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @php
                                // Section: pick a saved class list (fills teacher, subject and seats), or type another section.
                                $sectionValue = (string) old('section', $booking->section);
                                $isListed = $sectionValue !== '' && array_key_exists($sectionValue, $rosters);
                                $pick = $isListed ? $sectionValue : ($sectionValue !== '' ? '__other' : '');
                                $hasLists = count($rosters) > 0;
                            @endphp
                            <div class="col-sm-6">
                                <label class="form-label" for="{{ $hasLists ? 'section-pick' : 'f-section' }}">Section <span class="text-danger">*</span></label>
                                @if ($hasLists)
                                    <select id="section-pick" class="form-select @error('section') is-invalid @enderror">
                                        <option value="" @selected($pick === '')>Choose a class…</option>
                                        <optgroup label="Class lists">
                                            @foreach (array_keys($rosters) as $name)
                                                <option value="{{ $name }}" @selected($pick === $name)>{{ $name }}</option>
                                            @endforeach
                                        </optgroup>
                                        <option value="__other" @selected($pick === '__other')>Other section (type it)…</option>
                                    </select>
                                @endif
                                <input id="f-section" name="section" autocomplete="off" class="form-control {{ $hasLists ? 'mt-2' : '' }} @error('section') is-invalid @enderror {{ $hasLists && $pick !== '__other' ? 'd-none' : '' }}"
                                       value="{{ $sectionValue }}" placeholder="e.g., 12-ICT A" maxlength="50" required aria-label="Section name">
                                @error('section')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="f-teacher">Teacher in charge <span class="text-danger">*</span></label>
                                <input id="f-teacher" name="teacher_in_charge" class="form-control @error('teacher_in_charge') is-invalid @enderror" value="{{ old('teacher_in_charge', $booking->teacher_in_charge) }}" placeholder="e.g., Ms. Cruz" maxlength="100" required>
                                @error('teacher_in_charge')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="f-purpose">Purpose</label>
                                <input id="f-purpose" name="purpose" class="form-control" value="{{ old('purpose', $booking->purpose) }}" placeholder="e.g., Programming activity" maxlength="255">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="f-date">Date <span class="text-danger">*</span></label>
                                <input id="f-date" type="date" name="booking_date" class="form-control @error('booking_date') is-invalid @enderror" value="{{ old('booking_date', $booking->booking_date?->toDateString()) }}" required>
                                @error('booking_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label" for="f-start">Start time <span class="text-danger">*</span></label>
                                <input id="f-start" type="time" name="start_time" class="form-control @error('start_time') is-invalid @enderror" value="{{ old('start_time', $booking->start_time) }}" required>
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label" for="f-end">End time <span class="text-danger">*</span></label>
                                <input id="f-end" type="time" name="end_time" class="form-control @error('end_time') is-invalid @enderror" value="{{ old('end_time', $booking->end_time) }}" required>
                                @error('end_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @unless ($booking->exists)
                                <div class="col-12">
                                    <div class="surface-chip p-2 px-3">
                                        <div class="form-check form-switch mb-0">
                                            <input type="hidden" name="repeat_weekly" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="repeatWeekly" name="repeat_weekly" value="1" @checked($repeat) data-toggle-target="repeatUntilWrap">
                                            <label class="form-check-label small fw-semibold" for="repeatWeekly"><i class="bi bi-arrow-repeat me-1"></i>Repeat every week (regular class schedule)</label>
                                        </div>
                                        <div id="repeatUntilWrap" class="mt-2 {{ $repeat ? '' : 'd-none' }}">
                                            <label class="form-label" for="f-until">Last date of the series</label>
                                            <input id="f-until" type="date" name="repeat_until" class="form-control form-control-sm @error('repeat_until') is-invalid @enderror" value="{{ old('repeat_until') }}" max="{{ now()->addWeeks(config('labtrack.max_series_weeks'))->toDateString() }}">
                                            @error('repeat_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            <div class="cell-sub mt-1">Weeks that clash with another booking or a lab closure are skipped and listed after saving.</div>
                                        </div>
                                    </div>
                                </div>
                            @endunless
                            <div class="col-12">
                                <label class="form-label" for="f-remarks">Remarks</label>
                                <textarea id="f-remarks" name="remarks" rows="2" class="form-control" placeholder="Notes, e.g., damage observed">{{ old('remarks', $booking->remarks) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title-sm">Other bookings on this date</h2>
                        <div class="card-sub">Overlapping times are rejected. Back-to-back is allowed.</div>
                    </div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($closuresOnDate as $c)
                            <li class="list-group-item d-flex justify-content-between text-danger">
                                <span><i class="bi bi-slash-circle me-1"></i><b>{{ $c->timeLabel() }}</b> · Lab closed: {{ $c->reason }}</span>
                            </li>
                        @endforeach
                        @forelse ($sameDay as $s)
                            <li class="list-group-item d-flex justify-content-between">
                                <span><b>{{ $s->scheduleLabel() }}</b> · {{ $s->section }}</span>
                                <x-pill :variant="\App\Models\LabBooking::statusBadge($s->status)">{{ $s->status }}</x-pill>
                            </li>
                        @empty
                            @if ($closuresOnDate->isEmpty())
                                <li class="list-group-item text-muted">No other bookings on {{ $booking->booking_date?->format('M j, Y') }}.</li>
                            @endif
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="card-title-sm">Students <span class="badge bg-primary rounded-pill ms-1"><span id="student-count">0</span></span></h2>
                            <div class="card-sub">Counted automatically · capacity <span id="capacity-label">{{ $capacity ?: 'not limited' }}</span></div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-soft-secondary" id="auto-assign" title="Assign free Working PCs to students in order"><i class="bi bi-magic me-1"></i>Auto-assign PCs</button>
                            <button type="button" class="btn btn-sm btn-soft-primary" id="add-student"><i class="bi bi-plus-lg me-1"></i>Add student</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="cell-sub mb-2" id="roster-hint">{{ count($rosters) ? 'Choose a class under Section to fill in its students and their usual PCs.' : 'Tip: save a class list (with its seat plan) to fill bookings automatically.' }}</div>
                        <div id="capacity-warning" class="alert alert-warning py-2 small d-none">The number of students exceeds the laboratory capacity (<span data-cap-num>{{ $capacity }}</span>).</div>
                        @error('students')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                        @foreach ($errors->getMessages() as $key => $msgs)
                            @if (str_starts_with($key, 'students.'))
                                <div class="alert alert-danger py-1 small mb-2">Student #{{ ((int) explode('.', $key)[1]) + 1 }}: {{ $msgs[0] }}</div>
                            @endif
                        @endforeach

                        <div class="row g-2 small text-muted fw-semibold mb-1 d-none d-sm-flex">
                            <div class="col-auto" style="width:34px">#</div>
                            <div class="col">Student name</div>
                            <div class="col-sm-4">Computer unit (optional)</div>
                            <div class="col-auto" style="width:40px"></div>
                        </div>
                        <div id="student-list" data-capacity="{{ $capacity }}" data-next-index="{{ $students->count() }}">
                            @foreach ($students as $i => $s)
                                <div class="row g-2 align-items-center mb-2 student-row">
                                    <div class="col-auto text-muted small row-num" style="width:34px">{{ $i + 1 }}</div>
                                    <div class="col"><input type="text" name="students[{{ $i }}][name]" value="{{ $s['name'] }}" class="form-control form-control-sm @error('students.'.$i.'.name') is-invalid @enderror" placeholder="Full name" maxlength="100" aria-label="Student {{ $i + 1 }} name"></div>
                                    <div class="col-sm-4"><select name="students[{{ $i }}][equipment_id]" class="form-select form-select-sm unit-select @error('students.'.$i.'.equipment_id') is-invalid @enderror" aria-label="Student {{ $i + 1 }} computer">{!! $unitOptions($s['equipment_id']) !!}</select></div>
                                    <div class="col-auto" style="width:40px"><button type="button" class="btn btn-icon btn-soft-danger" data-remove-student title="Remove"><i class="bi bi-x-lg"></i></button></div>
                                </div>
                            @endforeach
                        </div>

                        <details class="mt-3">
                            <summary class="small text-primary">Paste a list of names</summary>
                            <textarea id="bulk-names" rows="4" class="form-control form-control-sm mt-2" placeholder="One name per line"></textarea>
                            <button type="button" id="bulk-add" class="btn btn-sm btn-soft-primary mt-2">Add names</button>
                        </details>
                        <div class="cell-sub mt-3"><i class="bi bi-info-circle"></i> Only Working computer units can be assigned. Units marked ⚠ have an open issue report. Assigning units lets the system show who last used each PC.</div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ $booking->exists ? route('bookings.show', $booking) : route('bookings.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>{{ $booking->exists ? 'Save Changes' : 'Save Booking' }}</button>
                </div>
            </div>
        </div>
    </form>

    <template id="student-row-template">
        <div class="row g-2 align-items-center mb-2 student-row">
            <div class="col-auto text-muted small row-num" style="width:34px"></div>
            <div class="col"><input type="text" name="students[__INDEX__][name]" class="form-control form-control-sm" placeholder="Full name" maxlength="100" aria-label="Student name"></div>
            <div class="col-sm-4"><select name="students[__INDEX__][equipment_id]" class="form-select form-select-sm unit-select" aria-label="Computer unit">{!! $unitOptions() !!}</select></div>
            <div class="col-auto" style="width:40px"><button type="button" class="btn btn-icon btn-soft-danger" data-remove-student title="Remove"><i class="bi bi-x-lg"></i></button></div>
        </div>
    </template>
    <script type="application/json" id="roster-data">@json($rosters)</script>
@endsection
