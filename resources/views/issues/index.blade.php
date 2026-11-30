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
                    data-action="{{ route('issues.store') }}" data-method="POST" data-title="Report an Issue" data-submit="Submit Report"
                    data-fill="{{ json_encode(['report_date' => today()->toDateString(), 'status' => 'Reported', 'priority' => 'Normal']) }}">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Report issue
            </button>
        @endif
    </x-page-header>

    <div class="card">
        <form method="GET">
            <x-keep-per-page />
            <div class="toolbar">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search problem, unit, or reporter" aria-label="Search issue reports">
                <button type="submit" class="visually-hidden" tabindex="-1">Search</button>
                <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Status">
                    <option value="">All statuses</option>
                    <option value="open" @selected($status === 'open')>Not resolved</option>
                    @foreach (IssueReport::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ IssueReport::LABELS[$s] }}</option>
                    @endforeach
                </select>
                <select name="priority" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Priority">
                    <option value="">Any priority</option>
                    @foreach (IssueReport::PRIORITIES as $p)
                        <option value="{{ $p }}" @selected($priority === $p)>{{ $p }} priority</option>
                    @endforeach
                </select>
                @if ($user->isStaff())
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="mine" value="1" id="mine" @checked($mine) onchange="this.form.submit()">
                        <label class="form-check-label small" for="mine">Only mine</label>
                    </div>
                @endif
                @if ($moreActive)<a href="{{ route('issues.index', array_filter(['q' => $search, 'status' => $status])) }}" class="small">Clear</a>@endif
                <span class="ms-auto cell-sub">{{ $issues->total() }} report(s)</span>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-cards">
                <thead>
                <tr><th>Equipment</th><th>Problem</th><th>Reported</th><th>Status</th><th class="text-center">Actions</th></tr>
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
                                <a href="{{ route('issues.show', $i) }}" class="text-reset link-row">{{ \Illuminate\Support\Str::limit($i->description, 80) }}</a>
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
                        <td class="text-center text-nowrap cell-actions">
                            <x-row-actions :label="'issue #'.$i->id" :actions="[
                                ['icon' => 'bi-pencil', 'label' => 'Edit', 'variant' => 'primary', 'show' => $user->canDo('issues', 'edit'), 'modal' => '#issueModal',
                                 'attrs' => ['data-action' => route('issues.update', $i), 'data-method' => 'PUT', 'data-title' => 'Edit issue report #'.$i->id, 'data-submit' => 'Save changes',
                                             'data-fill' => json_encode(['equipment_id' => $i->equipment_id, 'description' => $i->description, 'reporter_id' => $i->reporter_id, 'priority' => $i->priority, 'report_date' => $i->report_date->toDateString(), 'status' => $i->status])]],
                                ['icon' => 'bi-hourglass-split', 'label' => 'Mark in progress', 'variant' => 'info', 'show' => $user->canDo('issues', 'edit'),
                                 'enabled' => $i->status === 'Reported', 'reason' => $i->status === 'Resolved' ? 'This issue is already resolved' : 'Already in progress',
                                 'form' => route('issues.status', $i), 'method' => 'PATCH', 'fields' => ['status' => 'In Progress']],
                                ['icon' => 'bi-tools', 'label' => 'Create maintenance task', 'variant' => 'success', 'show' => $user->canDo('maintenance', 'create'),
                                 'enabled' => $i->status !== 'Resolved', 'reason' => 'This issue is already resolved',
                                 'href' => route('maintenance.index', ['issue' => $i->id])],
                                ['icon' => 'bi-trash', 'label' => 'Delete', 'variant' => 'danger', 'show' => $user->canDo('issues', 'delete'),
                                 'form' => route('issues.destroy', $i), 'method' => 'DELETE', 'confirm' => ['data-confirm' => 'Issue report for '.$i->equipment->property_no.' will be moved to the recycle bin. The administrator can restore it.', 'data-confirm-title' => 'Delete issue report?', 'data-confirm-ok' => 'Move to recycle bin', 'data-confirm-variant' => 'danger']],
                            ]" />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><p class="empty-line text-center">No issue reports match these filters. @if ($search || $status || $moreActive)<a href="{{ route('issues.index') }}">Clear filters</a>@endif</p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-foot :rows="$issues" />
    </div>
@endsection

@push('modals')
    @if ($user->canDo('issues', 'create') || $user->canDo('issues', 'edit'))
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
