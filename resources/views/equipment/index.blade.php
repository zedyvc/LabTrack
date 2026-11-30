@extends('layouts.app')
@section('title', 'Equipment')

@php
    use App\Models\Equipment;
    $user = auth()->user();
    $multiLab = $labs->where('is_active', true)->count() > 1;
    $moreActive = (int) ! empty($type) + (int) ! empty($labFilter);
@endphp

@section('content')
    <x-page-header title="Equipment inventory" subtitle="Every unit in the laboratory, its location, and its condition.">
        <x-export-menu type="inventory" label="the inventory" />
        <div class="dropdown">
            <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More inventory actions"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('equipment.labels', request()->query()) }}" target="_blank"><i class="bi bi-qr-code me-2" aria-hidden="true"></i>Print QR labels for this list</a></li>
                @if ($user->canDo('equipment', 'create'))
                    <li><a class="dropdown-item" href="{{ route('equipment.import') }}"><i class="bi bi-file-earmark-spreadsheet me-2" aria-hidden="true"></i>Import from a spreadsheet</a></li>
                @endif
            </ul>
        </div>
        @if ($user->canDo('equipment', 'create'))
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#equipmentModal"
                    data-action="{{ route('equipment.store') }}" data-method="POST" data-title="Add Equipment" data-submit="Add Equipment"
                    data-fill='{"date_acquired":"{{ today()->toDateString() }}","status":"Working","type":"Computer","lab_id":"{{ $labs->first()?->id }}"}'>
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add equipment
            </button>
        @endif
    </x-page-header>

    <div class="card">
        <form method="GET">
            <div class="toolbar">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search property no., name, or serial" aria-label="Search equipment">
                <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Status">
                    <option value="active" @selected($status === 'active')>In service</option>
                    @foreach (Equipment::STATUSES as $s)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'Under Repair' ? 'Under repair' : $s }}</option>
                    @endforeach
                    <option value="all" @selected($status === 'all')>Everything</option>
                </select>
                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#equipFilters" aria-expanded="{{ $moreActive ? 'true' : 'false' }}" aria-controls="equipFilters">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>More filters @if ($moreActive)<span class="filter-count">{{ $moreActive }}</span>@endif
                </button>
                <button class="btn btn-sm btn-light" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
                <span class="ms-auto cell-sub">{{ $equipment->total() }} unit(s)</span>
            </div>
            <div class="collapse toolbar-more {{ $moreActive ? 'show' : '' }}" id="equipFilters">
                <div class="toolbar">
                    <label class="small text-muted" for="f-type">Type</label>
                    <select id="f-type" name="type" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">All types</option>
                        @foreach (Equipment::TYPES as $t)
                            <option value="{{ $t }}" @selected($type === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                    @if ($multiLab)
                        <label class="small text-muted" for="f-lab">Laboratory</label>
                        <select id="f-lab" name="lab" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                            <option value="">All labs</option>
                            @foreach ($labs as $l)
                                <option value="{{ $l->id }}" @selected((string) $labFilter === (string) $l->id)>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($moreActive)<a href="{{ route('equipment.index', array_filter(['q' => $search, 'status' => $status])) }}" class="small ms-auto">Clear</a>@endif
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-cards">
                <thead>
                <tr><th>Property no.</th><th>Equipment</th><th>Location</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                @forelse ($equipment as $e)
                    <tr class="{{ $e->status === 'Archived' ? 'row-muted' : '' }}">
                        <td class="cell-primary"><a href="{{ route('equipment.show', $e) }}" class="fw-semibold text-decoration-none">{{ $e->property_no }}</a></td>
                        <td data-label="Equipment">
                            <div>
                                <div class="fw-semibold">{{ $e->name }}</div>
                                <div class="cell-sub">
                                    {{ $e->type }}{{ $e->brand_model ? ' · '.$e->brand_model : '' }}
                                    @if ($e->parent) · part of {{ $e->parent->property_no }}@endif
                                    @if ($e->components_count) · {{ $e->components_count }} part(s)@endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Location"><div>{{ $e->location ?: '—' }}@if ($multiLab && $e->lab)<div class="cell-sub">{{ $e->lab->name }}</div>@endif</div></td>
                        <td data-label="Status"><x-pill :variant="Equipment::statusBadge($e->status)">{{ $e->status === 'Under Repair' ? 'Under repair' : $e->status }}</x-pill></td>
                        <td class="text-end text-nowrap cell-actions">
                            <div class="actions">
                                @if ($user->canDo('equipment', 'edit'))
                                    <button class="btn btn-act btn-soft-secondary" data-bs-toggle="modal" data-bs-target="#equipmentModal"
                                            data-action="{{ route('equipment.update', $e) }}" data-method="PUT" data-title="Edit Equipment" data-submit="Save Changes"
                                            data-fill="{{ json_encode(\App\Support\EquipmentForm::fill($e)) }}">Edit</button>
                                @else
                                    <a href="{{ route('equipment.show', $e) }}" class="btn btn-act btn-soft-secondary">Open</a>
                                @endif
                                <div class="dropdown">
                                    <button class="btn btn-icon btn-ghost" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $e->property_no }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('equipment.show', $e) }}"><i class="bi bi-eye me-2" aria-hidden="true"></i>View details &amp; history</a></li>
                                        <li><a class="dropdown-item" href="{{ route('equipment.labels', ['ids' => [$e->id]]) }}" target="_blank"><i class="bi bi-qr-code me-2" aria-hidden="true"></i>Print QR label</a></li>
                                        @if ($e->status !== 'Archived' && $user->canDo('issues', 'create'))
                                            <li><a class="dropdown-item" href="{{ route('issues.index', ['report' => $e->id]) }}"><i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Report an issue</a></li>
                                        @endif
                                        @if ($e->status !== 'Archived' && $user->canDo('equipment', 'delete'))
                                            <li><hr class="dropdown-divider"></li>
                                            <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#archiveModal"
                                                        data-action="{{ route('equipment.archive', $e) }}" data-method="PATCH" data-title="Archive {{ $e->property_no }}"
                                                        data-fill="{{ json_encode(['disposed_at' => today()->toDateString()]) }}"><i class="bi bi-archive me-2" aria-hidden="true"></i>Archive</button></li>
                                        @elseif ($e->status === 'Archived' && $user->canDo('equipment', 'edit'))
                                            <li>
                                                <form method="POST" action="{{ route('equipment.restore', $e) }}" data-confirm="{{ $e->property_no }} will be returned to the active inventory with the status Working."
                                                      data-confirm-title="Restore equipment?" data-confirm-ok="Restore" data-confirm-variant="success" data-confirm-icon="bi-arrow-counterclockwise">
                                                    @csrf @method('PATCH')
                                                    <button class="dropdown-item"><i class="bi bi-arrow-counterclockwise me-2" aria-hidden="true"></i>Restore</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><p class="empty-line text-center">No equipment matches these filters. <a href="{{ route('equipment.index') }}">Clear filters</a></p></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($equipment->hasPages())
            <div class="card-body border-top py-2">{{ $equipment->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @if ($user->canDo('equipment', 'create') || $user->canDo('equipment', 'edit'))
        @include('equipment._modal')
    @endif
    @if ($user->canDo('equipment', 'delete'))
        @include('equipment._archive')
    @endif
@endpush
