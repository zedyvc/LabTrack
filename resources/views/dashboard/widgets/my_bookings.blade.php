<x-widget name="my_bookings" title="My bookings" :hidden="$hidden" :link="route('bookings.index')" link-label="Lab schedule">
    @forelse ($myBookings as $b)
        <div class="list-row">
            <span class="list-date"><span>{{ $b->booking_date->format('M') }}</span><b>{{ $b->booking_date->format('j') }}</b></span>
            <span class="flex-grow-1 overflow-hidden">
                <span class="d-block fw-semibold text-truncate">{{ $b->section }} · {{ $b->scheduleLabel() }}</span>
                <span class="d-block cell-sub text-truncate">{{ $b->booking_date->isToday() ? 'Today' : $b->booking_date->format('l') }}{{ $b->purpose ? ' · '.$b->purpose : '' }}{{ $b->decision_note && $b->status === 'Declined' ? ' · '.$b->decision_note : '' }}</span>
            </span>
            <x-pill :variant="\App\Models\LabBooking::statusBadge($b->status)">{{ ['Requested' => 'Waiting', 'Booked' => 'Approved'][$b->status] ?? $b->status }}</x-pill>
        </div>
    @empty
        <p class="empty-line">No upcoming bookings.
            @if ($user->canRequestBooking())<a href="{{ route('bookings.request') }}">Request the lab</a>@endif
        </p>
    @endforelse
</x-widget>
