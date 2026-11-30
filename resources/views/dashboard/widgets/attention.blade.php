<x-widget name="attention" title="Needs attention" :hidden="$hidden">
    @forelse ($attention as $row)
        <a href="{{ $row['url'] }}" class="list-row">
            <span class="list-icon {{ $row['tone'] ? 'bg-soft-'.$row['tone'] : '' }}"><i class="bi {{ $row['icon'] }}" aria-hidden="true"></i></span>
            <span class="flex-grow-1 overflow-hidden">
                <span class="d-block fw-semibold">{{ $row['label'] }}</span>
                @if ($row['detail'])<span class="d-block cell-sub text-truncate">{{ $row['detail'] }}</span>@endif
            </span>
            <span class="count-pill {{ $row['tone'] ? 'is-'.$row['tone'] : '' }}">{{ $row['count'] }}</span>
            <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
        </a>
    @empty
        <p class="empty-line"><i class="bi bi-check2-circle text-success me-1" aria-hidden="true"></i>All clear. Nothing needs you right now.</p>
    @endforelse
</x-widget>
