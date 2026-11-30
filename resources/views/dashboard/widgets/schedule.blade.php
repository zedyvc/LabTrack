@php $canManage = $user->canDo('bookings', 'edit'); @endphp
<x-widget name="schedule" title="Today's schedule" :hidden="$hidden" :link="route('bookings.index')" link-label="Open schedule">
    @forelse ($todayBookings as $b)
        @php $tag = $canManage ? 'a' : 'div'; @endphp
        <{{ $tag }} @if ($canManage) href="{{ route('bookings.show', $b) }}" @endif class="list-row">
            <span class="list-time">{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $b->start_time)->format('g:i A') }}</span>
            <span class="flex-grow-1 overflow-hidden">
                <span class="d-block fw-semibold text-truncate">{{ $b->section }}</span>
                <span class="d-block cell-sub text-truncate">{{ $b->teacher_in_charge }} · until {{ \Illuminate\Support\Carbon::createFromFormat('H:i', $b->end_time)->format('g:i A') }} · {{ $b->number_of_students }} students</span>
            </span>
            @if ($b->isOverstaying())
                <x-pill variant="overstay">+{{ $b->currentOverstayMinutes() }}m</x-pill>
            @else
                <x-pill :variant="\App\Models\LabBooking::statusBadge($b->status)">{{ $b->status }}</x-pill>
            @endif
        </{{ $tag }}>
    @empty
        <p class="empty-line">No bookings today.
            @if ($user->canDo('bookings', 'create'))<a href="{{ route('bookings.create') }}">Add a booking</a>
            @elseif ($user->canRequestBooking())<a href="{{ route('bookings.request') }}">Request the lab</a>@endif
        </p>
    @endforelse
</x-widget>
