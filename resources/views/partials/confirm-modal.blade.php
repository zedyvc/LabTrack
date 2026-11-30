{{--
    Styled replacement for window.confirm(). Any form with data-confirm="message" opens this first.
    Optional: data-confirm-title, data-confirm-ok (button text),
              data-confirm-variant (primary|success|warning|danger), data-confirm-icon (bootstrap icon class).
--}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true" aria-labelledby="confirmTitle">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px">
        <div class="modal-content confirm-modal">
            <div class="modal-body text-center px-4 pt-4 pb-2">
                <div class="confirm-icon mx-auto mb-3" data-confirm-icon-wrap>
                    <i class="bi bi-question-lg" data-confirm-icon></i>
                </div>
                <h5 class="fw-bold mb-2" id="confirmTitle" data-confirm-title>Please confirm</h5>
                <p class="text-muted mb-0" data-confirm-message></p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-3 gap-2">
                <button type="button" class="btn btn-light border flex-fill" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary flex-fill" data-confirm-ok>Confirm</button>
            </div>
        </div>
    </div>
</div>
