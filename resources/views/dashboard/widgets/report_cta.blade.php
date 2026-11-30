<x-widget name="report_cta" title="Report a problem" :hidden="$hidden">
    <div class="d-flex gap-3 align-items-start">
        <span class="list-icon bg-soft-warning" style="width:44px;height:44px;font-size:var(--fs-lg)"><i class="bi bi-tools" aria-hidden="true"></i></span>
        <div>
            <p class="mb-1 fw-semibold">Is a computer or device not working?</p>
            <p class="cell-sub mb-3">Tell the lab custodian. It takes about a minute, and you will be notified when it is fixed.</p>
            <a href="{{ route('issues.index', ['new' => 1]) }}" class="btn btn-sm {{ $user->isTeacher() ? 'btn-light' : 'btn-primary' }}"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Report an issue</a>
        </div>
    </div>
</x-widget>
