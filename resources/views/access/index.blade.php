@extends('layouts.app')
@section('title', 'Access Control')

@php
    use App\Support\Permissions;
    $me = auth()->user();
    $isOld = old('_modal') === 'userModal';
@endphp

@section('content')
    <h1 class="lt-page-title">Access Control</h1>
    <p class="lt-page-sub">Manage user accounts and review what each system role is allowed to access.</p>

    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <h2 class="card-title-sm">User Accounts</h2>
                <div class="card-sub">{{ $users->total() }} account(s) found</div>
            </div>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#userModal"
                    data-action="{{ route('access.users.store') }}" data-method="POST" data-title="Add User Account" data-submit="Create Account"
                    data-fill="{{ json_encode(['role' => 'reporter', 'reporter_type' => 'student', 'is_active' => '1']) }}">
                <i class="bi bi-plus-lg me-1"></i>Add Account
            </button>
        </div>
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm search" placeholder="Search records...">
            <div class="ms-auto d-flex gap-2 align-items-center">
                <span class="small text-muted">Filter by:</span>
                <select name="role" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach (Permissions::ROLES as $k => $label)
                        <option value="{{ $k }}" @selected($role === $k)>{{ $label }}</option>
                    @endforeach
                    <option value="inactive" @selected($role === 'inactive')>Inactive accounts</option>
                </select>
                <button class="btn btn-sm btn-light"><i class="bi bi-search"></i></button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Account</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $u->name }}</div>
                            @if ($u->is($me))<div class="cell-sub">Current account</div>@endif
                        </td>
                        <td>{{ $u->username }}</td>
                        <td>{{ $u->email ?: '—' }}</td>
                        <td><x-pill :variant="['admin' => 'primary', 'custodian' => 'info', 'reporter' => 'secondary'][$u->role]">{{ $u->role_label }}</x-pill></td>
                        <td><x-pill :variant="$u->is_active ? 'success' : 'secondary'">{{ $u->is_active ? 'Active' : 'Inactive' }}</x-pill></td>
                        <td class="text-end">
                            <div class="actions">
                                <button class="btn btn-act btn-soft-primary" data-bs-toggle="modal" data-bs-target="#userModal"
                                        data-action="{{ route('access.users.update', $u) }}" data-method="PUT" data-title="Edit User Account" data-submit="Save Changes"
                                        data-fill="{{ json_encode(['name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'role' => $u->role, 'reporter_type' => $u->reporter_type ?? 'student', 'is_active' => $u->is_active ? '1' : '0']) }}">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                @if ($u->is($me))
                                    <span class="you-chip" data-tip="You cannot deactivate your own account"><i class="bi bi-person-lock"></i> You</span>
                                @elseif ($u->is_active)
                                    <form method="POST" action="{{ route('access.users.toggle', $u) }}"
                                          data-confirm="{{ $u->name }} will no longer be able to sign in or be chosen as a reporter. Their records stay in the system."
                                          data-confirm-title="Deactivate account?" data-confirm-ok="Deactivate" data-confirm-variant="danger" data-confirm-icon="bi-person-slash">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-act btn-soft-danger"><i class="bi bi-person-slash"></i> Deactivate</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('access.users.toggle', $u) }}"
                                          data-confirm="{{ $u->name }} will be able to sign in again."
                                          data-confirm-title="Activate account?" data-confirm-ok="Activate" data-confirm-variant="success" data-confirm-icon="bi-person-check">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-act btn-soft-success"><i class="bi bi-person-check"></i> Activate</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-body border-top py-2">{{ $users->links() }}</div>
        @endif
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <h2 class="card-title-sm">Role Access</h2>
                <div class="card-sub">Only administrators can view and manage this access list. The Administrator always has full access.</div>
            </div>
            <form method="POST" action="{{ route('access.permissions.reset') }}"
                  data-confirm="Custodian and Reporter permissions will go back to the defaults in Table 4. Any changes you made will be lost."
                  data-confirm-title="Reset permissions?" data-confirm-ok="Reset to defaults" data-confirm-variant="warning" data-confirm-icon="bi-arrow-counterclockwise">
                @csrf
                <button class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset to defaults</button>
            </form>
        </div>
        <form method="POST" action="{{ route('access.permissions.update') }}">
            @csrf @method('PUT')
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                    <tr>
                        <th rowspan="2">Module</th>
                        <th colspan="4" class="text-center border-start">Administrator</th>
                        <th colspan="4" class="text-center border-start">Laboratory Custodian</th>
                        <th colspan="4" class="text-center border-start">Reporter</th>
                    </tr>
                    <tr>
                        @foreach (['admin', 'custodian', 'reporter'] as $r)
                            @foreach (Permissions::ACTIONS as $a)
                                <th class="text-center {{ $loop->first ? 'border-start' : '' }}" style="font-size:.65rem">{{ ucfirst($a) }}</th>
                            @endforeach
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach (Permissions::MODULES as $module => $label)
                        <tr>
                            <td class="fw-semibold">{{ $label }}</td>
                            @foreach (['admin', 'custodian', 'reporter'] as $r)
                                @foreach (Permissions::ACTIONS as $a)
                                    @php $on = $r === 'admin' || ($matrix[$r][$module]?->{'can_'.$a} ?? false); @endphp
                                    <td class="text-center {{ $loop->first ? 'border-start' : '' }}">
                                        <input type="checkbox" class="form-check-input" name="perm[{{ $r }}][{{ $module }}][{{ $a }}]" value="1"
                                               @checked($on) @disabled($r === 'admin') aria-label="{{ Permissions::ROLES[$r] }} {{ $a }} {{ $label }}">
                                    </td>
                                @endforeach
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <td class="fw-semibold">Access Control (accounts &amp; roles)</td>
                        <td colspan="4" class="text-center border-start"><x-pill variant="success">Full</x-pill></td>
                        <td colspan="4" class="text-center border-start text-muted small">No access</td>
                        <td colspan="4" class="text-center border-start text-muted small">No access</td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top d-flex justify-content-between align-items-center">
                <div class="cell-sub">Reporters always see only their own issue reports. Booking "Create" lets a role record walk-in bookings; "Edit" covers Time In/Out.</div>
                <button class="btn btn-primary btn-sm">Save permissions</button>
            </div>
        </form>
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true" data-modal-form>
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <form method="POST" action="{{ route('access.users.store') }}">
                    <x-modal-state id="userModal" :action="route('access.users.store')" title="Add User Account" />
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Add User Account</h5>
                            <div class="modal-sub">Set the account details, role, and access status.</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input name="name" class="form-control @error('name', 'user') is-invalid @enderror" value="{{ $isOld ? old('name') : '' }}" placeholder="Enter full name" required maxlength="100">
                            <x-field-error name="name" bag="user" />
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label">Username</label>
                                <input name="username" class="form-control @error('username', 'user') is-invalid @enderror" value="{{ $isOld ? old('username') : '' }}" placeholder="e.g., jdelacruz" required maxlength="50">
                                <x-field-error name="username" bag="user" />
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">Email Address <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="email" name="email" class="form-control @error('email', 'user') is-invalid @enderror" value="{{ $isOld ? old('email') : '' }}" placeholder="name@school.edu">
                                <x-field-error name="email" bag="user" />
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label">Role</label>
                                <select name="role" class="form-select" data-role-select="reporterTypeWrap" data-default="reporter">
                                    @foreach (Permissions::ROLES as $k => $label)
                                        <option value="{{ $k }}" @selected(($isOld ? old('role') : 'reporter') === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6" id="reporterTypeWrap">
                                <label class="form-label">Reporter type</label>
                                <select name="reporter_type" class="form-select" data-default="student">
                                    <option value="student" @selected(($isOld ? old('reporter_type') : 'student') === 'student')>Student</option>
                                    <option value="teacher" @selected($isOld && old('reporter_type') === 'teacher')>Teacher</option>
                                </select>
                                <x-field-error name="reporter_type" bag="user" />
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Status</label>
                            <select name="is_active" class="form-select" data-default="1">
                                <option value="1" @selected(! $isOld || old('is_active') === '1')>Active</option>
                                <option value="0" @selected($isOld && old('is_active') === '0')>Inactive</option>
                            </select>
                        </div>
                        <div class="mb-1">
                            <label class="form-label"><span data-show-when-method="POST">Temporary Password</span><span data-show-when-method="PUT" class="d-none">Reset Password <span class="text-muted fw-normal">(leave blank to keep)</span></span></label>
                            <input type="text" name="password" class="form-control @error('password', 'user') is-invalid @enderror" placeholder="At least 8 characters" autocomplete="new-password">
                            <x-field-error name="password" bag="user" />
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm px-3">Create Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endpush
