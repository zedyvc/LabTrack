@extends('layouts.app')
@section('title', 'Issue Reports')

@php
    use App\Models\IssueReport;
    $user = auth()->user();
    $moreActive = (int) ($priority !== null && $priority !== '') + (int) $mine;
@endphp

@section('content')
    <x-page-header :title="$user->isReporter() ? 'My Issue Reports' : 'Issue Reports'"
                   :subtitle="$user->isReporter() ? 'Report broken equipment and follow its repair.' : 'Problems reported by students and teachers.'">
        <x-export-menu type="issues" :dated="true" label="issue reports" />
        @if ($user->canDo('issues', 'create'))
            <button class="btn btn-primary btn-sm" id="reportIssueBtn" data-bs-toggle="modal" data-bs-target="#issueModal"
                    data-action="{{ route('issues.store') }}" data-method="POST"
                    data-fill="{{ json_encode(['report_date' => today()->toDateString(), 'status' => 'Reported', 'priority' => 'Normal']) }}">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Report issue
            </button>
        @endif
    </x-page-header>

    <div class="card">
        <form method="GET">
            <div class="toolbar">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search problem, unit, or reporter" aria-label="Search issue reports">
                <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Status">
                    <option value="">All statuses</option>
                    <option value="open" @selected($status === 'open')>Not resolved</option>
                    @foreach (IssueReport::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ IssueReport::LABELS[$s] }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#issueFilters" aria-expanded="{{ $moreActive ? 'true' : 'false' }}" aria-controls="issueFilters">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>More filters @if ($moreActive)<span class="filter-count">{{ $moreActive }}</span>@endif
                </button>
                <button class="btn btn-sm btn-light" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
                <span class="ms-auto cell-sub">{{ $issues->total() }} report(s)</span>
            </div>
            <div class="collapse toolbar-more {{ $moreActive ? 'show' : '' }}" id="issueFilters">
                <div class="toolbar">
                    <label class="small text-muted" for="f-priority">Priority</label>
                    <select id="f-priority" name="priority" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">Any</option>
                        @foreach (IssueReport::PRIORITIES as $p)
                            <option value="{{ $p }}" @selected($priority === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                    @if ($user->isStaff())
                        <div class="form-check form-switch ms-2 mb-0">
                            <input class="form-check-input" type="checkbox" name="mine" value="1" id="mine" @checked($mine) onchange="this.form.submit()">
                            <label class="form-check-label small" for="mine">Only reports I submitted</label>
                        </div>
                    @endif
                    @if ($moreActive)<a href="{{ route('issues.index', array_filter(['q' => $search, 'status' => $status])) }}" class="small ms-auto">Clear</a>@endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-cards">
                <thead>
                <tr><th>Equipment</th><th>Problem</th><th>Reported</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                @forelse ($issues as $i)
                    <tr>
                        <td class="cell-primary">
                            <a href="{{ route('issues.show', $i) }}" class="fw-semibold text-decoration-none">{{ $i->equipment->property_no }}</a>
                            <div class="cell-sub">{{ $i->equipment->name }}</div>
                        </td>
                        <td data-label="Problem" style="max-width:340px">
                            <div>
                                {{ \Illuminate\Support\Str::limit($i->description, 80) }}
                                <div class="cell-sub d-flex flex-wrap gap-2 mt-1">
                                    @if ($i->priority !== 'Normal')<x-pill :variant="IssueReport::priorityBadge($i->priority)" class="pill-plain">{{ $i->priority }}</x-pill>@endif
                                    @if ($i->photo_path)<span><i class="bi bi-image" aria-hidden="true"></i> Photo</span>@endif
                                    @if ($i->comments_count)<span><i class="bi bi-chat-left-text" aria-hidden="true"></i> {{ $i->comments_count }}</span>@endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Reported" class="text-nowrap">
                            <div>{{ $i->report_date->format('M j, Y') }}<div class="cell-sub">{{ $i->reporter->name }}</div></div>
                        </td>
                        <td data-label="Status"><x-pill :variant="IssueReport::statusBadge($i->status)">{{ IssueReport::LABELS[$i->status] }}</x-pill></td>
                        <td class="text-end text-nowrap cell-actions">
                            <div class="actions">
                                <a href="{{ route('issues.show', $i) }}" class="btn btn-act btn-soft-secondary">Open</a>
                                @php
                                    $canStart = $user->canDo('issues', 'edit') && $i->status === 'Reported';
                                    $canTask = $user->canDo('maintenance', 'create') && $i->status !== 'Resolved';
                                    $canDelete = $user->canDo('issues', 'delete');
                                @endphp
                                @if ($canStart || $canTask || $canDelete)
                                    <div class="dropdown">
                                        <button class="btn btn-icon btn-ghost" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for issue #{{ $i->id }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($canStart)
                                                <li>
                                                    <form method="POST" action="{{ route('issues.status', $i) }}">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="In Progress">
                                                        <button class="dropdown-item"><i class="bi bi-hourglass-split me-2" aria-hidden="true"></i>Mark in progress</button>
                                                    </form>
                                                </li>
                                            @endif
                                            @if ($canTask)
                                                <li><a class="dropdown-item" href="{{ route('maintenance.index', ['issue' => $i->id]) }}"><i class="bi bi-tools me-2" aria-hidden="true"></i>Create maintenance task</a></li>
                                            @endif
                                            @if ($canDelete)
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form method="POST" action="{{ route('issues.destroy', $i) }}" data-confirm="Issue report for {{ $i->equipment->property_no }} will be moved to the recycle bin. The administrator can restore it."
                                                          data-confirm-title="Delete issue report?" data-confirm-ok="Move to recycle bin" data-confirm-variant="danger">
                                                        @csrf @method('DELETE')
                                                        <button class="dropdown-item text-danger"><i class="bi bi-trash me-2" aria-hidden="true"></i>Delete</button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><p class="empty-line text-center">No issue reports match these filters. @if ($search || $status || $moreActive)<a href="{{ route('issues.index') }}">Clear filters</a>@endif</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($issues->hasPages())
            <div class="card-body border-top py-2">{{ $issues->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @if ($user->canDo('issues', 'create'))
        @include('issues._modal')
    @endif
@endpush

@push('scripts')
    @if ((request('report') || request('new')) && $user->canDo('issues', 'create'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('reportIssueBtn');
                const modal = document.getElementById('issueModal');
                @if (request('report'))
                    modal.addEventListener('shown.bs.modal', () => {
                        const sel = modal.querySelector('select[name="equipment_id"]');
                        sel.value = @json((string) request('report'));
                        sel.dispatchEvent(new Event('change'));
                    }, { once: true });
                @endif
                btn.click();
            });
        </script>
    @endif
@endpush
