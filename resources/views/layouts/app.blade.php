@php
    $user = auth()->user();
    $errorBags = session('errors') ? session('errors')->getBags() : [];
    $hasErrors = collect($errorBags)->contains(fn ($bag) => $bag->any());
    $reopenModal = $hasErrors ? old('_modal') : null;
    $overstayCount = count($nav['overstaying'] ?? []);
    $navGroups = [
        'Overview' => [
            ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'bi-grid-1x2', 'label' => 'Dashboard', 'show' => $user->canDo('dashboard')],
            ['route' => 'insights', 'match' => 'insights', 'icon' => 'bi-graph-up-arrow', 'label' => 'Insights', 'show' => $user->canDo('reports')],
        ],
        'Equipment' => [
            ['route' => 'equipment.index', 'match' => 'equipment.*', 'icon' => 'bi-pc-display', 'label' => 'Inventory', 'show' => $user->canDo('equipment')],
            ['route' => 'issues.index', 'match' => 'issues.*', 'icon' => 'bi-exclamation-triangle', 'label' => $user->isReporter() ? 'My Issue Reports' : 'Issue Reports', 'show' => $user->canDo('issues'),
                'badge' => $nav['open_issues'] ?? 0, 'badgeClass' => 'text-bg-primary', 'tip' => 'new reports'],
            ['route' => 'maintenance.index', 'match' => 'maintenance.*', 'icon' => 'bi-tools', 'label' => 'Maintenance', 'show' => $user->canDo('maintenance'),
                'badge' => $nav['overdue_tasks'] ?? 0, 'badgeClass' => 'text-bg-danger', 'tip' => 'overdue tasks'],
            ['route' => 'preventive.index', 'match' => 'preventive.*', 'icon' => 'bi-calendar-check', 'label' => 'Preventive Schedule', 'show' => $user->canDo('preventive'),
                'badge' => $nav['preventive_due'] ?? 0, 'badgeClass' => 'text-bg-warning', 'tip' => 'due today or overdue'],
        ],
        'Laboratory' => [
            ['route' => 'bookings.index', 'match' => ['bookings.*'], 'icon' => 'bi-calendar2-week', 'label' => $user->canDo('bookings', 'create') ? 'Lab Booking' : 'Lab Schedule', 'show' => $user->canDo('bookings'),
                'badge' => $overstayCount ?: ($nav['requests'] ?? 0), 'badgeClass' => $overstayCount ? 'text-bg-danger' : 'badge-accent', 'tip' => $overstayCount ? 'overstaying now' : 'requests waiting'],
            ['route' => 'sections.index', 'match' => 'sections.*', 'icon' => 'bi-people', 'label' => 'Class Lists', 'show' => $user->canViewClassLists()],
        ],
        'Administration' => [
            ['route' => 'access.index', 'match' => 'access.*', 'icon' => 'bi-shield-lock', 'label' => 'Access Control', 'show' => $user->isAdmin()],
            ['route' => 'admin.activity', 'match' => 'admin.activity', 'icon' => 'bi-clock-history', 'label' => 'Activity Log', 'show' => $user->isAdmin()],
            ['route' => 'admin.trash', 'match' => 'admin.trash*', 'icon' => 'bi-trash3', 'label' => 'Recycle Bin', 'show' => $user->isAdmin()],
            ['route' => 'admin.settings', 'match' => 'admin.settings', 'icon' => 'bi-gear', 'label' => 'Labs & Backup', 'show' => $user->isAdmin()],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f3b22">
    <meta name="app-timezone" content="{{ config('app.timezone') }}">
    <title>@yield('title', 'Dashboard') · LabTrack</title>
    @include('partials.theme-init')
    @include('partials.sidebar-init')
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=13">
    @stack('head')
</head>
<body
    @if ($reopenModal) data-reopen-modal="{{ $reopenModal }}" data-reopen-action="{{ old('_modal_action') }}" data-reopen-method="{{ old('_modal_method', 'POST') }}" data-reopen-title="{{ old('_modal_title') }}" @endif
    @hasSection('autorefresh') data-autorefresh="@yield('autorefresh')" @endif
>
<a href="#main" class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary btn-sm" style="z-index:2000">Skip to content</a>
<div class="lt-backdrop" data-sidebar-backdrop></div>

<aside class="lt-sidebar" id="sidebar" aria-label="Main menu">
    <a href="{{ route('dashboard') }}" class="lt-brand text-decoration-none" data-nav-tip="LabTrack · Dashboard">
        <img src="{{ asset(config('labtrack.logo')) }}" alt="{{ config('labtrack.school_name') }} logo" class="lt-logo-img">
        <div class="lt-brand-text">
            <div class="lt-brand-name">Lab<span>Track</span></div>
            <div class="lt-brand-sub">{{ config('labtrack.lab_name') }}</div>
        </div>
    </a>
    <nav class="lt-nav" aria-label="Main">
        @foreach ($navGroups as $group => $items)
            @php
                $visible = array_filter($items, fn ($i) => $i['show']);
                $groupKey = \Illuminate\Support\Str::slug($group);
                $hasActive = collect($visible)->contains(fn ($i) => request()->routeIs(...(array) $i['match']));
            @endphp
            @if ($visible)
                {{-- The first group (Dashboard) is always shown; the others fold. Closed by default, except the one holding the current page. --}}
                @if (! $loop->first)
                    <div class="lt-nav-group {{ $hasActive ? 'is-open' : '' }}" data-nav-group="{{ $groupKey }}" @if ($hasActive) data-has-active @endif>
                    <button type="button" class="lt-nav-label" aria-expanded="{{ $hasActive ? 'true' : 'false' }}" aria-controls="nav-{{ $groupKey }}">
                        <span>{{ $group }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="lt-nav-items" id="nav-{{ $groupKey }}"><div>
                @endif
                @foreach ($visible as $item)
                    <a href="{{ route($item['route']) }}" class="{{ request()->routeIs(...(array) $item['match']) ? 'active' : '' }}"
                       data-nav-tip="{{ $item['label'] }}{{ ! empty($item['badge']) ? ' · '.$item['badge'].' '.$item['tip'] : '' }}"
                       @if (request()->routeIs(...(array) $item['match'])) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i><span class="lt-label">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span class="badge rounded-pill {{ $item['badgeClass'] }}"><span class="visually-hidden">, </span>{{ $item['badge'] }}<span class="visually-hidden"> {{ $item['tip'] }}</span></span>
                        @endif
                    </a>
                @endforeach
                @if (! $loop->first)
                    </div></div></div>
                @endif
            @endif
        @endforeach
        {{-- Re-open the groups this user opened before, before the menu is drawn (no flicker). --}}
        <script>
            (function () {
                var open = [];
                try { open = JSON.parse(localStorage.getItem('lt-nav-open') || '[]'); } catch (e) { /* storage blocked */ }
                document.querySelectorAll('[data-nav-group]').forEach(function (g) {
                    if (open.indexOf(g.getAttribute('data-nav-group')) !== -1) {
                        g.classList.add('is-open');
                        g.querySelector('.lt-nav-label').setAttribute('aria-expanded', 'true');
                    }
                });
            })();
        </script>
    </nav>
    <button type="button" class="lt-collapse" data-sidebar-toggle aria-controls="sidebar" aria-expanded="true" aria-label="Collapse menu" data-nav-tip="Expand menu (Ctrl+B)">
        <i class="bi bi-chevron-left" aria-hidden="true"></i><span class="lt-label">Collapse menu</span>
    </button>
    <button type="button" class="lt-user" data-bs-toggle="modal" data-bs-target="#accountModal" data-nav-tip="{{ $user->name }} · Account settings" aria-label="Account settings for {{ $user->name }}">
        <span class="lt-avatar" aria-hidden="true">{{ $user->initials }}</span>
        <span class="lt-user-text flex-grow-1">
            <span class="lt-user-name d-block text-truncate">{{ $user->name }}</span>
            <span class="lt-user-role d-block text-truncate">{{ $user->role_label }}</span>
        </span>
        <i class="bi bi-gear" aria-hidden="true"></i>
    </button>
</aside>

<div class="lt-main">
    <header class="lt-topbar">
        <button class="lt-icon-btn d-lg-none" data-toggle-sidebar aria-controls="sidebar" aria-expanded="false" aria-label="Open menu"><i class="bi bi-list"></i></button>
        <div class="lt-topbar-title d-none d-xl-block text-truncate">{{ config('labtrack.system_name') }}</div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="text-muted small d-none d-md-inline me-1 lt-clock"><i class="bi bi-clock me-1"></i><span data-clock>{{ now()->format('D, M j, Y · g:i A') }}</span></span>

            @include('partials.theme-switch')

            {{-- Notifications --}}
            <div class="dropdown">
                <button class="lt-icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications{{ ($nav['unread'] ?? 0) ? ' ('.$nav['unread'].' unread)' : '' }}">
                    <i class="bi bi-bell"></i>
                    @if ($nav['unread'] ?? 0)<span class="lt-dot">{{ $nav['unread'] > 99 ? '99+' : $nav['unread'] }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu">
                    <div class="notif-head">
                        <strong class="small">Notifications</strong>
                        @if ($nav['unread'] ?? 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
                                <button class="btn btn-link btn-sm p-0 small text-decoration-none">Mark all read</button>
                            </form>
                        @endif
                    </div>
                    <div class="notif-list">
                        @forelse ($nav['notifications'] ?? [] as $n)
                            <a href="{{ route('notifications.open', $n->id) }}" class="notif-item {{ $n->read_at ? '' : 'unread' }}">
                                <span class="notif-icon bg-soft-{{ $n->data['variant'] ?? 'primary' }}"><i class="bi {{ $n->data['icon'] ?? 'bi-bell' }}"></i></span>
                                <span class="overflow-hidden">
                                    <span class="notif-title d-block">{{ $n->data['title'] ?? '' }}</span>
                                    <span class="notif-body d-block text-truncate">{{ $n->data['body'] ?? '' }}</span>
                                    <span class="notif-time">{{ $n->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        @empty
                            <div class="empty-state py-4"><i class="bi bi-bell-slash"></i>You're all caught up.</div>
                        @endforelse
                    </div>
                    <a href="{{ route('notifications.index') }}" class="d-block text-center small py-2 text-decoration-none border-top">See all notifications</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle fw-semibold d-flex align-items-center gap-2 lt-user-menu" data-bs-toggle="dropdown" aria-label="Account menu for {{ $user->name }}">
                    <span class="lt-avatar" style="width:26px;height:26px" aria-hidden="true">{{ $user->initials }}</span>
                    <span class="d-none d-md-inline">{{ $user->name }}</span>
                    <span class="text-muted fw-normal d-none d-xl-inline">· {{ ['admin' => 'Admin', 'custodian' => 'Custodian', 'reporter' => 'Reporter'][$user->role] }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#accountModal"><i class="bi bi-person-gear me-2"></i>Account settings</button></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="lt-content" id="main">
        @if ($overstayCount && ! request()->routeIs('bookings.index', 'dashboard'))
            <div class="alert alert-overstay d-flex align-items-center gap-2 py-2" role="alert">
                <i class="bi bi-alarm-fill"></i>
                <div class="flex-grow-1">
                    <strong>Overstay alert:</strong>
                    @foreach ($nav['overstaying'] as $o)
                        {{ $o->section }} (+{{ $o->currentOverstayMinutes() }} min){{ ! $loop->last ? ',' : '' }}
                    @endforeach
                    is still in the laboratory past the scheduled end time.
                </div>
                <a href="{{ route('bookings.index', ['date' => 'all', 'status' => 'overstay']) }}" class="btn btn-sm btn-danger">View</a>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2" role="status" data-autodismiss="5000">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-warning alert-dismissible fade show py-2" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('info'))
            <div class="alert alert-info alert-dismissible fade show py-2" role="status" data-autodismiss="5000">
                <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if ($errors->any() && ! $reopenModal)
            <div class="alert alert-danger py-2" role="alert">
                <i class="bi bi-x-circle me-1"></i> Please correct the following:
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

@include('partials.account-modal')
@include('partials.confirm-modal')
@stack('modals')

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts-before')
<script src="{{ asset('js/app.js') }}?v=10"></script>
@stack('scripts')
</body>
</html>
