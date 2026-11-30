{{-- Dashboard widget card with a "⋯" menu (Hide this widget / Customize dashboard). --}}
@props(['name', 'title', 'hidden' => false, 'link' => null, 'linkLabel' => 'View all'])
<section {{ $attributes->merge(['class' => 'card widget']) }} data-widget="{{ $name }}" aria-labelledby="w-{{ $name }}-title" @if ($hidden) hidden @endif>
    <header class="widget-head">
        <h2 class="card-title-sm" id="w-{{ $name }}-title">{{ $title }}</h2>
        <div class="widget-tools">
            @if ($link)<a href="{{ $link }}" class="widget-link">{{ $linkLabel }}</a>@endif
            <div class="dropdown">
                <button type="button" class="btn btn-icon btn-ghost" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Options for {{ $title }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item" data-widget-hide="{{ $name }}"><i class="bi bi-eye-slash me-2" aria-hidden="true"></i>Hide this widget</button></li>
                    <li><button type="button" class="dropdown-item" data-bs-toggle="offcanvas" data-bs-target="#customizePanel"><i class="bi bi-sliders me-2" aria-hidden="true"></i>Customize dashboard</button></li>
                </ul>
            </div>
        </div>
    </header>
    <div class="widget-body">{{ $slot }}</div>
</section>
