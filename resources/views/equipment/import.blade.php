@extends('layouts.app')
@section('title', 'Import Equipment')

@section('content')
    <a href="{{ route('equipment.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Back to equipment</a>
    <h1 class="lt-page-title mt-2">Import Equipment</h1>
    <p class="lt-page-sub">Upload the custodian's existing inventory (CSV or .xlsx). Rows are checked one by one before anything is saved.</p>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title-sm">1. Download the template</h2></div>
                <div class="card-body">
                    <p class="small text-muted mb-2">Fill in one row per unit. Keep the first row (headings) unchanged.</p>
                    <div class="d-flex gap-2 mb-3">
                        <a href="{{ route('equipment.import.template', 'xlsx') }}" class="btn btn-soft-primary btn-sm"><i class="bi bi-download me-1"></i>Template (.xlsx)</a>
                        <a href="{{ route('equipment.import.template', 'csv') }}" class="btn btn-soft-secondary btn-sm"><i class="bi bi-download me-1"></i>Template (.csv)</a>
                    </div>
                    <table class="table table-sm small">
                        <thead><tr><th>Column</th><th>Rule</th></tr></thead>
                        <tbody>
                        <tr><td>Property No</td><td><b>Required</b>, unique</td></tr>
                        <tr><td>Name</td><td><b>Required</b></td></tr>
                        <tr><td>Type</td><td>{{ implode(', ', \App\Models\Equipment::TYPES) }}</td></tr>
                        <tr><td>Brand Model, Serial No, Location</td><td>Optional</td></tr>
                        <tr><td>Date Acquired</td><td>YYYY-MM-DD or MM/DD/YYYY, not in the future</td></tr>
                        <tr><td>Status</td><td>{{ implode(', ', \App\Models\Equipment::STATUSES) }} (blank = Working)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title-sm">2. Upload the file</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('equipment.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" accept=".csv,.xlsx" class="form-control form-control-sm @error('file') is-invalid @enderror" required>
                        @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="cell-sub mt-1">CSV or XLSX only, up to 5 MB.</div>
                        <button class="btn btn-primary btn-sm mt-3 w-100"><i class="bi bi-eye me-1"></i>Preview</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @if ($summary)
                <div class="card mb-3 border-success">
                    <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-clipboard-check me-1 text-success"></i>Import summary</h2></div>
                    <div class="card-body">
                        <p class="mb-2"><b>{{ $summary['imported'] }}</b> record(s) imported · <b>{{ count($summary['skipped']) }}</b> skipped.</p>
                        @if ($summary['skipped'])
                            <p class="small text-muted mb-1">Fix the skipped rows in your file and import them again.</p>
                            <table class="table table-sm">
                                <thead><tr><th>Row</th><th>Property no.</th><th>Reason</th></tr></thead>
                                <tbody>
                                @foreach ($summary['skipped'] as $s)
                                    <tr class="row-invalid"><td>{{ $s['row'] }}</td><td>{{ $s['property_no'] ?: '—' }}</td><td class="text-danger">{{ $s['reason'] }}</td></tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endif
                        <a href="{{ route('equipment.index') }}" class="btn btn-soft-primary btn-sm">Go to equipment list</a>
                    </div>
                </div>
            @endif

            @if ($preview)
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="card-title-sm">3. Preview – {{ $preview['filename'] }}</h2>
                            <div class="card-sub">{{ count($preview['rows']) }} row(s): <span class="text-success fw-semibold">{{ $preview['valid'] }} valid</span> · <span class="text-danger fw-semibold">{{ $preview['invalid'] }} with errors</span> (skipped and listed in the summary)</div>
                        </div>
                        <div class="d-flex gap-2">
                            <form method="POST" action="{{ route('equipment.import.cancel') }}">@csrf
                                <button class="btn btn-light btn-sm border">Cancel</button>
                            </form>
                            <form method="POST" action="{{ route('equipment.import.confirm') }}" data-confirm="{{ $preview['valid'] }} valid row(s) will be added to the inventory.{{ $preview['invalid'] ? ' '.$preview['invalid'].' row(s) with errors will be skipped and listed in the summary.' : '' }}"
                                  data-confirm-title="Import equipment?" data-confirm-ok="Import {{ $preview['valid'] }} row(s)" data-confirm-variant="primary" data-confirm-icon="bi-file-earmark-arrow-up">@csrf
                                <button class="btn btn-primary btn-sm" @disabled($preview['valid'] === 0)>Import {{ $preview['valid'] }} Valid Row(s)</button>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height: 65vh">
                        <table class="table table-sm">
                            <thead class="sticky-top">
                            <tr><th>Row</th><th>Property no.</th><th>Name</th><th>Type</th><th>Date acquired</th><th>Location</th><th>Status</th><th>Check</th></tr>
                            </thead>
                            <tbody>
                            @foreach ($preview['rows'] as $r)
                                <tr class="{{ $r['errors'] ? 'row-invalid' : '' }}">
                                    <td>{{ $r['row'] }}</td>
                                    <td>{{ $r['data']['property_no'] ?: '—' }}</td>
                                    <td>{{ $r['data']['name'] ?: '—' }}</td>
                                    <td>{{ $r['data']['type'] }}</td>
                                    <td>{{ $r['data']['date_acquired'] ?? '—' }}</td>
                                    <td>{{ $r['data']['location'] ?? '—' }}</td>
                                    <td>{{ $r['data']['status'] }}</td>
                                    <td class="small">
                                        @if ($r['errors'])
                                            @foreach ($r['errors'] as $err)<div class="text-danger"><i class="bi bi-x-lg"></i> {{ $err }}</div>@endforeach
                                        @else
                                            <span class="text-success"><i class="bi bi-check-lg"></i> Valid</span>
                                        @endif
                                        @foreach ($r['notes'] as $note)<div class="text-muted"><i class="bi bi-info-circle"></i> {{ $note }}</div>@endforeach
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif (! $summary)
                <div class="card"><div class="empty-state"><i class="bi bi-file-earmark-spreadsheet"></i>Upload a file to see a row-by-row preview here.</div></div>
            @endif
        </div>
    </div>
@endsection
