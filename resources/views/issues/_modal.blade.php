@php
    use App\Models\IssueReport;
    $me = auth()->user();
    $isOld = old('_modal') === 'issueModal';
@endphp
<div class="modal fade" id="issueModal" tabindex="-1" aria-hidden="true" data-modal-form>
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('issues.store') }}" enctype="multipart/form-data">
                <x-modal-state id="issueModal" :action="route('issues.store')" />
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Report an Issue</h5>
                        <div class="modal-sub">Record the equipment problem and reporter.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Equipment</label>
                        <select name="equipment_id" class="form-select @error('equipment_id', 'issue') is-invalid @enderror" required data-last-used-target="issueLastUsed" data-default="">
                            <option value="">Select existing equipment</option>
                            @foreach ($equipmentOptions as $opt)
                                <option value="{{ $opt['id'] }}" data-last="{{ $opt['last'] }}" @selected($isOld && old('equipment_id') == $opt['id'])>{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="equipment_id" bag="issue" />
                        <div id="issueLastUsed" class="small mt-2 p-2 hint-box d-none"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Problem Description</label>
                        <textarea name="description" rows="3" class="form-control @error('description', 'issue') is-invalid @enderror" placeholder="Describe the equipment problem" required maxlength="2000">{{ $isOld ? old('description') : '' }}</textarea>
                        <x-field-error name="description" bag="issue" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reported By</label>
                        @if ($me->isStaff())
                            <input type="text" class="form-control @error('reporter_id', 'issue') is-invalid @enderror" list="accountList" data-account-search="reporterId" placeholder="Type a name to search accounts" autocomplete="off">
                            <input type="hidden" name="reporter_id" id="reporterId" data-clear value="{{ $isOld ? old('reporter_id') : '' }}">
                            <datalist id="accountList">
                                @foreach ($accounts as $a)
                                    <option data-id="{{ $a->id }}" value="{{ $a->name }} ({{ $a->username }})">{{ $a->role === 'reporter' ? ucfirst($a->reporter_type ?? 'reporter') : ucfirst($a->role) }}</option>
                                @endforeach
                            </datalist>
                            <div class="cell-sub mt-1" data-account-hint>Start typing to select a matching active account.</div>
                            <x-field-error name="reporter_id" bag="issue" />
                        @else
                            <input class="form-control" value="{{ $me->name }}" disabled>
                        @endif
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select" data-default="Normal">
                                @foreach (IssueReport::PRIORITIES as $p)
                                    <option value="{{ $p }}" @selected(($isOld ? old('priority') : 'Normal') === $p)>{{ $p }}{{ $p === 'Urgent' ? ' – class cannot continue' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 d-flex align-items-end" data-show-when-method="POST">
                            <div class="form-check mb-2">
                                <input type="hidden" name="unit_unusable" value="0">
                                <input class="form-check-input" type="checkbox" name="unit_unusable" value="1" id="unitUnusable" @checked($isOld && old('unit_unusable'))>
                                <label class="form-check-label small" for="unitUnusable"><b>The unit cannot be used</b><br><span class="cell-sub">Marks it Defective so it is not assigned to students</span></label>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label">Date Reported</label>
                            <input type="date" name="report_date" class="form-control @error('report_date', 'issue') is-invalid @enderror" value="{{ $isOld ? old('report_date') : today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            <x-field-error name="report_date" bag="issue" />
                        </div>
                        @if ($me->isStaff())
                            <div class="col-sm-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" data-default="Reported">
                                    @foreach (IssueReport::STATUSES as $s)
                                        <option value="{{ $s }}" @selected(($isOld ? old('status') : 'Reported') === $s)>{{ IssueReport::LABELS[$s] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="status" value="Reported" data-keep>
                        @endif
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Photo Evidence <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control @error('photo', 'issue') is-invalid @enderror">
                        <div class="cell-sub mt-1">JPG, PNG, or WEBP up to {{ round(config('labtrack.photo_max_kb') / 1024) }} MB.@if ($isOld) Please choose the photo again.@endif<span data-show-when-method="PUT" class="d-none"> Leave empty to keep the current photo.</span></div>
                        <x-field-error name="photo" bag="issue" />
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>
