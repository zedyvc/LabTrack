@extends('layouts.app')
@section('title', 'Activity Log')

@php use App\Models\ActivityLog; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Activity Log</h1>
            <p class="lt-page-sub">Every change in the system: who did it, what changed, and when. Entries cannot be edited or deleted.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <h2 class="card-title-sm">Entries</h2>
                <div class="card-sub">{{ $logs->total() }} entr{{ $logs->total() === 1 ? 'y' : 'ies' }}</div>
            </div>
            <x-export-menu type="activity" :dated="true" label="the activity log" :from="$filters['from'] ?? null" :to="$filters['to'] ?? null" />
        </div>
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm search" placeholder="Search description…" aria-label="Search">
            <select name="user" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()" aria-label="User">
                <option value="">All users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((string) ($filters['user'] ?? '') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <select name="subject" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()" aria-label="Record type">
                <option value="">All records</option>
                @foreach (ActivityLog::SUBJECTS as $k => $label)
                    <option value="{{ $k }}" @selected(($filters['subject'] ?? '') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="event" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()" aria-label="Event">
                <option value="">All events</option>
                @foreach ($events as $e)
                    <option value="{{ $e }}" @selected(($filters['event'] ?? '') === $e)>{{ ucfirst($e) }}</option>
                @endforeach
            </select>
            <div class="input-group input-group-sm" style="width:auto">
                <span class="input-group-text">From</span>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control form-control-sm" aria-label="From">
            </div>
            <div class="input-group input-group-sm" style="width:auto">
                <span class="input-group-text">To</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control form-control-sm" aria-label="To">
            </div>
            <button class="btn btn-sm btn-light" aria-label="Apply"><i class="bi bi-search"></i></button>
            @if (array_filter($filters))<a href="{{ route('admin.activity') }}" class="btn btn-sm btn-link">Clear</a>@endif
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>When</th><th>User</th><th>Event</th><th>Record</th><th>What happened</th><th>IP</th></tr></thead>
                <tbody>
                @forelse ($logs as $l)
                    <tr>
                        <td class="text-nowrap">{{ $l->created_at->format('M j, Y') }}<div class="cell-sub">{{ $l->created_at->format('g:i:s A') }}</div></td>
                        <td>{{ $l->user?->name ?? 'System' }}</td>
                        <td><x-pill :variant="ActivityLog::eventBadge($l->event)">{{ ucfirst($l->event) }}</x-pill></td>
                        <td class="text-nowrap">{{ $l->subjectLabel() }}@if ($l->subject_id)<div class="cell-sub">#{{ $l->subject_id }}</div>@endif</td>
                        <td style="max-width:460px">
                            {{ $l->description }}
                            @if ($lines = $l->changeLines())
                                <details class="mt-1">
                                    <summary class="cell-sub">{{ count($lines) }} change(s)</summary>
                                    <ul class="cell-sub mb-0 ps-3 mt-1">
                                        @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td class="cell-sub">{{ $l->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-clock-history"></i>No activity matches these filters.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-body border-top py-2">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
