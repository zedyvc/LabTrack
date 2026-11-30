@php $me = auth()->user(); @endphp
<div class="modal fade" id="accountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="POST" action="{{ route('account.update') }}">
                <x-modal-state id="accountModal" :action="route('account.update')" method="PUT" />
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Account Settings</h5>
                        <div class="modal-sub">Manage your profile and account.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-2 p-2 mb-3 surface-chip">
                        <span class="lt-avatar">{{ $me->initials }}</span>
                        <div>
                            <div class="fw-semibold">{{ $me->name }}</div>
                            <div class="cell-sub">{{ $me->role_label }} · {{ '@'.$me->username }}</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input name="name" class="form-control" value="{{ old('_modal') === 'accountModal' ? old('name') : $me->name }}" required maxlength="100">
                        <x-field-error name="name" bag="account" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('_modal') === 'accountModal' ? old('email') : $me->email }}" placeholder="name@school.edu">
                        <x-field-error name="email" bag="account" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <input class="form-control" value="{{ $me->role_label }}" disabled>
                    </div>
                    <hr>
                    <div class="mb-2 small fw-semibold">Change password <span class="text-muted fw-normal">(leave blank to keep the current password)</span></div>
                    <div class="mb-2">
                        <input type="password" name="current_password" class="form-control" placeholder="Current password" autocomplete="current-password">
                        <x-field-error name="current_password" bag="account" />
                    </div>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <input type="password" name="password" class="form-control" placeholder="New password" autocomplete="new-password">
                        </div>
                        <div class="col-sm-6">
                            <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm new password" autocomplete="new-password">
                        </div>
                    </div>
                    <x-field-error name="password" bag="account" />
                    <hr>
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <div class="small fw-semibold">Colour theme</div>
                            <div class="cell-sub">Saved on this device.</div>
                        </div>
                        <div class="seg" role="group" aria-label="Colour theme">
                            <button type="button" data-theme-set="light"><i class="bi bi-sun"></i> Light<i class="bi bi-check2 d-none"></i></button>
                            <button type="button" data-theme-set="dark"><i class="bi bi-moon-stars"></i> Dark<i class="bi bi-check2 d-none"></i></button>
                            <button type="button" data-theme-set="auto"><i class="bi bi-circle-half"></i> Auto<i class="bi bi-check2 d-none"></i></button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="submit" form="logout-form" class="btn btn-soft-danger btn-sm px-3">Log Out</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Save Changes</button>
                </div>
            </form>
            <form id="logout-form" method="POST" action="{{ route('logout') }}">@csrf</form>
        </div>
    </div>
</div>
