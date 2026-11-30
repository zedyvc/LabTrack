{{--
    "Download" button with PDF and CSV options. Carries the current page filters,
    plus an optional date range for dated lists.
    <x-export-menu type="issues" :dated="true" label="issue reports" />
--}}
@props(['type', 'dated' => false, 'label' => 'records', 'from' => null, 'to' => null, 'module' => null])
@php
    $u = auth()->user();
    $meta = \App\Http\Controllers\ExportController::META[$type];
    $allowed = $type === 'activity' ? $u->isAdmin() : ($u->canDo('reports', 'view') && $u->canDo($module ?? $meta[1], 'view'));
    $carry = collect(request()->query())->except(['page', 'format', 'from', 'to'])->filter(fn ($v) => is_scalar($v) && $v !== '');
    $menuId = 'export-'.$type;
@endphp
@if ($allowed)
    <div class="dropdown">
        <button class="btn btn-sm btn-light d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-controls="{{ $menuId }}">
            <i class="bi bi-download"></i><span class="d-none d-sm-inline"> Download</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end export-menu" id="{{ $menuId }}">
            <form method="GET" action="{{ route('exports.download', $type) }}" data-export-form>
                @foreach ($carry as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <div class="small fw-semibold mb-1">Download {{ $label }}</div>
                <div class="cell-sub mb-2">Uses the filters on this page.</div>
                @if ($dated)
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label" for="{{ $menuId }}-from">From</label>
                            <input type="date" name="from" id="{{ $menuId }}-from" value="{{ $from }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="{{ $menuId }}-to">To</label>
                            <input type="date" name="to" id="{{ $menuId }}-to" value="{{ $to }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="cell-sub mb-2">Leave the dates blank to include all dates.</div>
                @endif
                <div class="d-grid gap-2">
                    <button class="export-btn" name="format" value="pdf">
                        <span class="ext bg-soft-danger">PDF</span>
                        <span>PDF report<small>Printable, with school header</small></span>
                    </button>
                    <button class="export-btn" name="format" value="csv">
                        <span class="ext bg-soft-success">CSV</span>
                        <span>CSV spreadsheet<small>Opens in Excel or Google Sheets</small></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
