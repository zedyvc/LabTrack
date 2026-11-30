@extends('layouts.app')
@section('title', 'Dashboard')
@section('autorefresh', '60')

@php
    use App\Support\Dashboard;
    $greeting = now()->hour < 12 ? 'Good morning' : (now()->hour < 18 ? 'Good afternoon' : 'Good evening');
    $zoneNames = ['top' => 'Top row', 'main' => 'Main column', 'side' => 'Side column'];
    $visibleIn = fn ($zone) => count(array_diff($zones[$zone], $layout['hidden'])) > 0;
    $mainOn = $visibleIn('main');
    $sideOn = $visibleIn('side');
@endphp

@section('content')
    <x-page-header :title="$greeting.', '.\Illuminate\Support\Str::before($user->name, ' ')" :subtitle="today()->format('l, F j').' · '.config('labtrack.lab_name')">
        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="offcanvas" data-bs-target="#customizePanel" aria-controls="customizePanel">
            <i class="bi bi-sliders me-1" aria-hidden="true"></i>Customize
        </button>
        @if ($user->canDo('bookings', 'create'))
            <a href="{{ route('bookings.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New booking</a>
        @elseif ($user->canRequestBooking())
            <a href="{{ route('bookings.request') }}" class="btn btn-sm btn-primary"><i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Request the lab</a>
        @endif
    </x-page-header>

    @if ($overstaying->isNotEmpty())
        <div class="alert alert-overstay d-flex flex-wrap align-items-center gap-2" role="alert">
            <i class="bi bi-alarm-fill" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <strong>Overstay alert ({{ $overstaying->count() }}):</strong>
                @foreach ($overstaying as $o)
                    {{ $o->section }} (+{{ $o->currentOverstayMinutes() }} min){{ ! $loop->last ? ';' : '' }}
                @endforeach
            </div>
            <a href="{{ route('bookings.index', ['date' => 'all', 'status' => 'overstay']) }}" class="btn btn-sm btn-danger">Record Time Out</a>
        </div>
    @endif

    <div class="dash" data-dashboard data-save-url="{{ route('account.dashboard-prefs') }}" data-layout="{{ json_encode($layout) }}">
        <div class="dash-zone" data-zone="top">
            @foreach ($zones['top'] as $key)
                @include('dashboard.widgets.'.$key, ['hidden' => in_array($key, $layout['hidden'], true)])
            @endforeach
        </div>
        <div class="row g-3 align-items-start">
            <div class="{{ $sideOn ? 'col-lg-8' : 'col-12' }}" data-zone-col="main" @unless ($mainOn) hidden @endunless>
                <div class="dash-zone" data-zone="main">
                    @foreach ($zones['main'] as $key)
                        @include('dashboard.widgets.'.$key, ['hidden' => in_array($key, $layout['hidden'], true)])
                    @endforeach
                </div>
            </div>
            <div class="{{ $mainOn ? 'col-lg-4' : 'col-12' }}" data-zone-col="side" @unless ($sideOn) hidden @endunless>
                <div class="dash-zone" data-zone="side">
                    @foreach ($zones['side'] as $key)
                        @include('dashboard.widgets.'.$key, ['hidden' => in_array($key, $layout['hidden'], true)])
                    @endforeach
                </div>
            </div>
        </div>
        <p class="empty-line text-center" data-dash-empty @if (count($layout['hidden']) < count($layout['order'])) hidden @endif>
            All widgets are hidden. <button type="button" class="btn btn-link p-0 align-baseline" data-bs-toggle="offcanvas" data-bs-target="#customizePanel">Choose what to show</button>
        </p>
    </div>
@endsection

@push('modals')
    {{-- Customize dashboard --}}
    <div class="offcanvas offcanvas-end customize-panel" tabindex="-1" id="customizePanel" aria-labelledby="customizeTitle">
        <div class="offcanvas-header">
            <div>
                <h2 class="offcanvas-title h5 fw-bold mb-0" id="customizeTitle">Customize dashboard</h2>
                <div class="modal-sub">Saved to your account, so other users of this computer are not affected.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            @foreach ($zones as $zone => $keys)
                @if ($keys)
                    <h3 class="cust-zone-title">{{ $zoneNames[$zone] }}</h3>
                    <ul class="cust-list" data-cust-zone="{{ $zone }}" aria-label="{{ $zoneNames[$zone] }} widgets">
                        @foreach ($keys as $key)
                            @php [$label, , $icon, $desc] = Dashboard::WIDGETS[$key]; $label = Dashboard::label($key, $user); @endphp
                            <li class="cust-item" data-key="{{ $key }}" draggable="true">
                                <span class="cust-handle" aria-hidden="true" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></span>
                                <i class="bi {{ $icon }} cust-icon" aria-hidden="true"></i>
                                <div class="flex-grow-1 overflow-hidden">
                                    <label class="cust-label" for="cust-{{ $key }}">{{ $label }}</label>
                                    <div class="cust-desc">{{ $desc }}</div>
                                </div>
                                <div class="cust-move">
                                    <button type="button" class="btn btn-icon btn-ghost" data-cust-move="up" aria-label="Move {{ $label }} up"><i class="bi bi-chevron-up" aria-hidden="true"></i></button>
                                    <button type="button" class="btn btn-icon btn-ghost" data-cust-move="down" aria-label="Move {{ $label }} down"><i class="bi bi-chevron-down" aria-hidden="true"></i></button>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="cust-{{ $key }}" data-cust-toggle @checked(! in_array($key, $layout['hidden'], true))>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </div>
        <div class="customize-foot">
            <button type="button" class="btn btn-link p-0" data-cust-reset><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset to default</button>
            <span class="cell-sub" data-cust-status role="status" aria-live="polite"></span>
        </div>
    </div>

    {{-- "Widget hidden · Undo" --}}
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div class="toast align-items-center" id="undoToast" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="6000">
            <div class="d-flex align-items-center">
                <div class="toast-body" data-undo-text>Widget hidden.</div>
                <button type="button" class="btn btn-link btn-sm fw-semibold" data-undo>Undo</button>
                <button type="button" class="btn-close me-2" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    @if (in_array('usage_chart', $available, true))
        <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
        <script>
            (function () {
                const usage = @json($usage);
                LT.chart(document.getElementById('usageChart'), c => ({
                    type: 'bar',
                    data: {
                        labels: usage.map(u => u.label),
                        datasets: [{ label: 'Students', data: usage.map(u => u.students), backgroundColor: c('primary'), hoverBackgroundColor: c('accent'), borderRadius: 6, borderSkipped: 'bottom', maxBarThickness: 40 }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 200 },
                        plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: ctx => 'Sessions: ' + usage[ctx.dataIndex].sessions } } },
                        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, border: { display: false } } },
                    },
                }));
            })();
        </script>
    @endif
    <script src="{{ asset('js/dashboard.js') }}?v=5"></script>
@endpush
