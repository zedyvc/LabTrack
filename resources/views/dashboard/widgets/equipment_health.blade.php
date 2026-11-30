{{-- Equipment health: one card with a segmented bar instead of three status cards. --}}
@php
    $segments = [['Working', 'success', 'bi-check-circle'], ['Under Repair', 'warning', 'bi-wrench'], ['Defective', 'danger', 'bi-x-octagon']];
    $total = max(1, $health['total']);
@endphp
<x-widget name="equipment_health" title="Equipment health" :hidden="$hidden" :link="route('equipment.index')" link-label="Inventory">
    <div class="d-flex align-items-baseline gap-2 mb-2">
        <span class="stat-value">{{ $health['total'] }}</span>
        <span class="text-muted small" title="Archived units are not counted ({{ $health['archived'] }} archived)">units in service</span>
    </div>
    <div class="health-bar" role="img" aria-label="{{ $health['Working'] }} working, {{ $health['Under Repair'] }} under repair, {{ $health['Defective'] }} defective">
        @foreach ($segments as [$status, $tone])
            @if ($health[$status])<span style="width: {{ round($health[$status] / $total * 100, 2) }}%; background: var(--lt-{{ $tone }})"></span>@endif
        @endforeach
    </div>
    <ul class="health-legend">
        @foreach ($segments as [$status, $tone, $icon])
            <li>
                <a href="{{ route('equipment.index', ['status' => $status]) }}">
                    <span class="legend-dot" style="background: var(--lt-{{ $tone }})"></span>{{ $status === 'Under Repair' ? 'Under repair' : $status }}
                    <span class="ms-auto fw-semibold">{{ $health[$status] }}</span>
                    <span class="text-muted">{{ round($health[$status] / $total * 100) }}%</span>
                </a>
            </li>
        @endforeach
    </ul>
</x-widget>
