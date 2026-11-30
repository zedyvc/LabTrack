{{-- Light / Dark / System theme picker. Handled in public/js/app.js. --}}
<div class="dropdown {{ $class ?? '' }}">
    <button class="lt-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Colour theme" data-tip="Colour theme">
        <i class="bi bi-circle-half" data-theme-icon></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><button type="button" class="dropdown-item d-flex align-items-center gap-2" data-theme-set="light"><i class="bi bi-sun"></i> Light <i class="bi bi-check2 ms-auto d-none"></i></button></li>
        <li><button type="button" class="dropdown-item d-flex align-items-center gap-2" data-theme-set="dark"><i class="bi bi-moon-stars"></i> Dark <i class="bi bi-check2 ms-auto d-none"></i></button></li>
        <li><button type="button" class="dropdown-item d-flex align-items-center gap-2" data-theme-set="auto"><i class="bi bi-circle-half"></i> Same as device <i class="bi bi-check2 ms-auto d-none"></i></button></li>
    </ul>
</div>
