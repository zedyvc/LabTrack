{{--
    Consistent page header: back link, title, one-line subtitle, actions on the right.
    <x-page-header title="Equipment" subtitle="…" :back="route('…')" back-label="Back to …">
        <a class="btn btn-light act-secondary">Secondary</a>   ← hidden on phones
        <a class="btn btn-primary">Primary</a>
        <x-slot:more> <li><a class="dropdown-item">Secondary</a></li> </x-slot:more>   ← phone "More" menu
    </x-page-header>
--}}
@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back'])
<div {{ $attributes->merge(['class' => 'page-head']) }}>
    <div class="page-head-text">
        @if ($back)
            <a href="{{ $back }}" class="page-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ $backLabel }}</a>
        @endif
        <h1 class="lt-page-title">{{ $title }}</h1>
        @if ($subtitle)<p class="lt-page-sub">{{ $subtitle }}</p>@endif
        @isset($meta)<div class="page-meta">{{ $meta }}</div>@endisset
    </div>
    @if (trim($slot) !== '' || isset($more))
        <div class="page-actions">
            {{ $slot }}
            @if (isset($more) && trim($more) !== '')
                <div class="dropdown act-more">
                    <button class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots" aria-hidden="true"></i> More</button>
                    <ul class="dropdown-menu dropdown-menu-end">{{ $more }}</ul>
                </div>
            @endif
        </div>
    @endif
</div>
