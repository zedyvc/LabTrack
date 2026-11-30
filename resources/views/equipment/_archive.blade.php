@php
    use App\Models\Equipment;
    $isOld = old('_modal') === 'archiveModal';
@endphp
<div class="modal fade" id="archiveModal" tabindex="-1" aria-hidden="true" data-modal-form>
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="POST" action="#">
                <x-modal-state id="archiveModal" action="#" method="PATCH" title="Archive equipment" />
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Archive equipment</h5>
                        <div class="modal-sub">The unit stays in the inventory history but can no longer be selected for new reports, tasks, or bookings.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="ar-reason">Reason</label>
                        <select id="ar-reason" name="disposal_reason" class="form-select @error('disposal_reason', 'archive') is-invalid @enderror" required data-default="">
                            <option value="">Choose a reason</option>
                            @foreach (Equipment::DISPOSAL_REASONS as $r)
                                <option value="{{ $r }}" @selected($isOld && old('disposal_reason') === $r)>{{ $r }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="disposal_reason" bag="archive" />
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="ar-date">Date</label>
                            <input id="ar-date" type="date" name="disposed_at" class="form-control" value="{{ $isOld ? old('disposed_at') : today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            <x-field-error name="disposed_at" bag="archive" />
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="ar-ref">Reference no. <span class="text-muted fw-normal">(optional)</span></label>
                            <input id="ar-ref" name="disposal_reference" class="form-control" value="{{ $isOld ? old('disposal_reference') : '' }}" placeholder="e.g., IIRUP / transfer slip no." maxlength="100">
                        </div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="ar-rem">Remarks <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea id="ar-rem" name="disposal_remarks" rows="2" class="form-control" maxlength="1000">{{ $isOld ? old('disposal_remarks') : '' }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3"><i class="bi bi-archive me-1"></i>Archive</button>
                </div>
            </form>
        </div>
    </div>
</div>
