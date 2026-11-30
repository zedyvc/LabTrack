@extends('layouts.app')
@section('title', 'Request the Lab')

@section('content')
    <a href="{{ route('bookings.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Back to the schedule</a>
    <h1 class="lt-page-title mt-2">Request the laboratory</h1>
    <p class="lt-page-sub">Send a request to the laboratory custodian. You will get a notification when it is approved or declined.</p>

    @error('start_time')
        <div class="alert alert-danger py-2"><i class="bi bi-calendar-x me-1"></i>{{ $message }} Choose another time.</div>
    @enderror

    <div class="row g-3">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('bookings.request.store') }}" class="card" novalidate>
                @csrf
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12" @if ($labs->count() < 2) hidden @endif>
                            <label class="form-label" for="r-lab">Laboratory</label>
                            <select id="r-lab" name="lab_id" class="form-select">
                                @foreach ($labs as $l)
                                    <option value="{{ $l->id }}" @selected((string) old('lab_id') === (string) $l->id)>{{ $l->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="r-section">Section <span class="text-danger">*</span></label>
                            <input id="r-section" name="section" list="sectionList" class="form-control @error('section') is-invalid @enderror" value="{{ old('section') }}" placeholder="e.g., 12-ICT A" maxlength="50" required>
                            <datalist id="sectionList">@foreach ($sections as $s)<option value="{{ $s }}">@endforeach</datalist>
                            @error('section')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="r-count">Expected number of students <span class="text-danger">*</span></label>
                            <input id="r-count" type="number" min="1" max="500" name="number_of_students" class="form-control @error('number_of_students') is-invalid @enderror" value="{{ old('number_of_students') }}" required>
                            @error('number_of_students')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="r-purpose">Purpose <span class="text-danger">*</span></label>
                            <input id="r-purpose" name="purpose" class="form-control @error('purpose') is-invalid @enderror" value="{{ old('purpose') }}" placeholder="e.g., Spreadsheet activity" maxlength="255" required>
                            @error('purpose')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="r-date">Date <span class="text-danger">*</span></label>
                            <input id="r-date" type="date" name="booking_date" min="{{ today()->toDateString() }}" class="form-control @error('booking_date') is-invalid @enderror" value="{{ old('booking_date', today()->toDateString()) }}" required>
                            @error('booking_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label" for="r-start">Start <span class="text-danger">*</span></label>
                            <input id="r-start" type="time" name="start_time" class="form-control @error('start_time') is-invalid @enderror" value="{{ old('start_time') }}" required>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label" for="r-end">End <span class="text-danger">*</span></label>
                            <input id="r-end" type="time" name="end_time" class="form-control @error('end_time') is-invalid @enderror" value="{{ old('end_time') }}" required>
                            @error('end_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="r-remarks">Notes for the custodian <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea id="r-remarks" name="remarks" rows="2" class="form-control" maxlength="1000" placeholder="e.g., We need the projector">{{ old('remarks') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="card-body border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('bookings.index') }}" class="btn btn-light">Cancel</a>
                    <button class="btn btn-primary px-4"><i class="bi bi-send me-1"></i>Send request</button>
                </div>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title-sm">Before you request</h2></div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li class="mb-1">Check the <a href="{{ route('bookings.index') }}">laboratory schedule</a> for a free time.</li>
                        <li class="mb-1">A request does not reserve the time until the custodian approves it.</li>
                        <li>You can withdraw a request while it is still waiting.</li>
                    </ul>
                </div>
                @if ($closures->isNotEmpty())
                    <div class="card-header border-top"><h2 class="card-title-sm">Upcoming lab closures</h2></div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($closures as $c)
                            <li class="list-group-item"><b>{{ $c->closure_date->format('D, M j') }}</b> · {{ $c->timeLabel() }} · {{ $c->reason }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
