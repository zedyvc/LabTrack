@extends('layouts.app')
@section('title', 'Labs & Backup')

@php $isOld = old('_modal') === 'labModal'; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Labs &amp; Backup</h1>
            <p class="lt-page-sub">Manage the computer laboratories and keep a copy of the system's data.</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="card-title-sm">Laboratories</h2>
                        <div class="card-sub">With more than one lab, bookings, capacity, and equipment are kept per lab.</div>
                    </div>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#labModal"
                            data-action="{{ route('admin.labs.store') }}" data-method="POST" data-title="Add Laboratory" data-submit="Add Laboratory"
                            data-fill="{{ json_encode(['is_active' => 1]) }}">
                        <i class="bi bi-plus-lg me-1"></i>Add Lab
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Laboratory</th><th>Capacity</th><th class="text-center">Equipment</th><th class="text-center">Bookings</th><th>Status</th><th class="text-end">Edit</th></tr></thead>
                        <tbody>
                        @foreach ($labs as $l)
                            <tr>
                                <td><span class="fw-semibold">{{ $l->name }}</span>@if ($l->id === $defaultLabId) <x-pill variant="brand" class="pill-plain">Main</x-pill>@endif
                                    <div class="cell-sub">{{ $l->room ?: '—' }}</div></td>
                                <td>{{ $l->capacity ?? 'Working PCs' }}</td>
                                <td class="text-center">{{ $l->equipment_count }}</td>
                                <td class="text-center">{{ $l->bookings_count }}</td>
                                <td><x-pill :variant="$l->is_active ? 'success' : 'secondary'">{{ $l->is_active ? 'Active' : 'Inactive' }}</x-pill></td>
                                <td class="text-end">
                                    <button class="btn btn-icon btn-soft-primary" title="Edit" data-bs-toggle="modal" data-bs-target="#labModal"
                                            data-action="{{ route('admin.labs.update', $l) }}" data-method="PUT" data-title="Edit Laboratory" data-submit="Save Changes"
                                            data-fill="{{ json_encode(['name' => $l->name, 'room' => $l->room, 'capacity' => $l->capacity, 'is_active' => $l->is_active ? 1 : 0]) }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title-sm"><i class="bi bi-cloud-download me-1"></i>Backup</h2></div>
                <div class="card-body">
                    <p class="small mb-3">Downloads a ZIP file with the whole database and every issue photo. Keep it on a flash drive or cloud storage, outside this computer.</p>
                    <dl class="dl-grid mb-3">
                        <dt>Last backup</dt>
                        <dd>
                            @if ($lastBackup)
                                {{ \Illuminate\Support\Carbon::parse($lastBackup)->format('M j, Y g:i A') }}
                                <span class="cell-sub">({{ \Illuminate\Support\Carbon::parse($lastBackup)->diffForHumans() }})</span>
                            @else
                                <span class="text-danger fw-semibold">Never</span>
                            @endif
                        </dd>
                        <dt>Database size</dt><dd>{{ $dbSize !== null ? number_format($dbSize / 1024 / 1024, 2).' MB' : '—' }}</dd>
                        <dt>Issue photos</dt><dd>{{ $photoCount }}</dd>
                    </dl>
                    @if (! $lastBackup || \Illuminate\Support\Carbon::parse($lastBackup)->lt(now()->subDays(7)))
                        <div class="alert alert-warning small py-2"><i class="bi bi-exclamation-triangle me-1"></i>It has been more than a week since the last backup.</div>
                    @endif
                    <a href="{{ route('admin.backup') }}" class="btn btn-outline-primary w-100" data-no-loading><i class="bi bi-download me-1"></i>Download backup now</a>
                    <details class="mt-3 small">
                        <summary class="fw-semibold">How to restore a backup</summary>
                        <ol class="mt-2 ps-3 mb-0">
                            <li>Stop the LabTrack server.</li>
                            <li>Unzip the backup.</li>
                            <li>Copy <code>database/database.sqlite</code> into the LabTrack folder, replacing the old file.</li>
                            <li>Copy the <code>storage/app/private/issue-photos</code> folder into the LabTrack folder.</li>
                            <li>Start the server again.</li>
                        </ol>
                    </details>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="labModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.labs.store') }}">
                    <x-modal-state id="labModal" :action="route('admin.labs.store')" title="Add Laboratory" />
                    <div class="modal-header">
                        <div><h5 class="modal-title">Add Laboratory</h5><div class="modal-sub">Name, room, and maximum students per booking.</div></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input name="name" class="form-control @error('name', 'lab') is-invalid @enderror" value="{{ $isOld ? old('name') : '' }}" maxlength="100" required placeholder="e.g., JHS Computer Laboratory">
                            <x-field-error name="name" bag="lab" />
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-7">
                                <label class="form-label">Room / building <span class="text-muted fw-normal">(optional)</span></label>
                                <input name="room" class="form-control" value="{{ $isOld ? old('room') : '' }}" maxlength="100">
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label">Capacity</label>
                                <input type="number" name="capacity" min="1" max="500" class="form-control @error('capacity', 'lab') is-invalid @enderror" value="{{ $isOld ? old('capacity') : '' }}" placeholder="Working PCs">
                                <x-field-error name="capacity" bag="lab" />
                            </div>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="labActive" checked data-default-checked>
                            <label class="form-check-label small" for="labActive">Active (can be booked)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-3">Add Laboratory</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endpush
