{{-- Decline a teacher's booking request (opened by the Decline buttons). --}}
        <div class="modal fade" id="declineModal" tabindex="-1" aria-hidden="true" data-modal-form>
            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
                <div class="modal-content">
                    <form method="POST" action="#">
                        <x-modal-state id="declineModal" action="#" method="PATCH" title="Decline request" />
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title">Decline request</h5>
                                <div class="modal-sub">The teacher will see this reason.</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label">Reason</label>
                            <input name="decision_note" class="form-control" maxlength="255" required placeholder="e.g., The lab is reserved for the quarterly exam">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-danger btn-sm px-3">Decline</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
