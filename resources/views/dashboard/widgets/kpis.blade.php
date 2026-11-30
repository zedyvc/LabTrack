{{-- At most four key numbers. Colour only when the value needs action. --}}
@php
    use Illuminate\Support\Carbon;
    $pcRatio = $pcs['total'] ? $pcs['working'] / $pcs['total'] : 1;
    $over = $overstaying->first();
    $labTone = $over ? 'is-danger' : '';
    $labValue = $over ? 'Overstay' : ($inUse->isNotEmpty() ? 'In use' : 'Free');
    $labCaption = $over
        ? $over->section.' +'.$over->currentOverstayMinutes().' min past end'
        : ($inUse->isNotEmpty() ? $inUse->pluck('section')->join(', ') : ($nextBooking ? 'Next: '.Carbon::createFromFormat('H:i', $nextBooking->start_time)->format('g:i A').' · '.$nextBooking->section : 'No more sessions today'));
    $cards = [
        [
            'label' => 'Working PCs', 'icon' => 'bi-pc-display',
            'value' => $pcs['working'].'<small> / '.$pcs['total'].'</small>',
            'caption' => 'Ready for students', 'tip' => 'Computers marked Working. Archived units are not counted.',
            'tone' => $pcRatio < .8 ? 'is-warning' : '', 'url' => route('equipment.index', ['type' => 'Computer', 'status' => 'Working']), 'show' => $user->canDo('equipment'),
        ],
        $user->isStaff()
            ? [
                'label' => 'Needs attention', 'icon' => 'bi-bell',
                'value' => $needsAttention['total'],
                'caption' => $needsAttention['total'] ? $needsAttention['issues'].' open report(s) · '.$needsAttention['overdue'].' overdue task(s)' : 'All clear',
                'tip' => 'Unresolved issue reports plus overdue maintenance tasks.',
                'tone' => $needsAttention['overdue'] ? 'is-danger' : ($needsAttention['total'] ? 'is-warning' : ''), 'url' => route('issues.index', ['status' => 'open']), 'show' => true,
            ]
            : [
                'label' => 'My open reports', 'icon' => 'bi-inbox',
                'value' => $needsAttention['issues'], 'caption' => $needsAttention['issues'] ? 'Waiting for repair' : 'Nothing open',
                'tip' => 'Your issue reports that are not resolved yet.', 'tone' => '', 'url' => route('issues.index', ['status' => 'open']), 'show' => $user->canDo('issues'),
            ],
        [
            'label' => 'Lab now', 'icon' => 'bi-door-open', 'value' => $labValue, 'caption' => $labCaption,
            'tip' => 'Whether a class is in the laboratory right now.', 'tone' => $labTone, 'url' => route('bookings.index'), 'show' => $user->canDo('bookings'),
        ],
        [
            'label' => 'Bookings today', 'icon' => 'bi-calendar2-week', 'value' => $todayBookings->count(),
            'caption' => $nextBooking ? 'Next at '.Carbon::createFromFormat('H:i', $nextBooking->start_time)->format('g:i A') : ($todayBookings->isEmpty() ? 'None today' : 'None left today'),
            'tip' => 'Booked, in use, and completed sessions today.', 'tone' => '', 'url' => route('bookings.index'), 'show' => $user->canDo('bookings'),
        ],
    ];
    $cards = array_values(array_filter($cards, fn ($c) => $c['show']));
@endphp
<section class="widget widget-kpis" data-widget="kpis" aria-label="Key numbers" @if ($hidden) hidden @endif>
    <div class="row g-3">
        @foreach ($cards as $c)
            <div class="col-6 col-xl-3">
                <a href="{{ $c['url'] }}" class="d-block h-100 text-reset text-decoration-none" title="{{ $c['tip'] }}">
                    <div class="card stat-card {{ $c['tone'] }}">
                        <div class="stat-icon {{ $c['tone'] === 'is-danger' ? 'bg-soft-danger' : ($c['tone'] === 'is-warning' ? 'bg-soft-warning' : '') }}"><i class="bi {{ $c['icon'] }}" aria-hidden="true"></i></div>
                        <div class="overflow-hidden">
                            <div class="stat-label">{{ $c['label'] }}</div>
                            <div class="stat-value">{!! $c['value'] !!}</div>
                            <div class="stat-hint text-truncate">{{ $c['caption'] }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>
