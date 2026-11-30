@php
    $u = auth()->user();
    $compact = $compact ?? false;
    $endLabel = \Illuminate\Support\Carbon::createFromFormat('H:i', $b->end_time)->format('g:i A');
@endphp
<div class="actions">
@if ($b->status === 'Requested')
    <form method="POST" action="{{ route('bookings.approve', $b) }}">
        @csrf @method('PATCH')
        <button class="btn btn-act btn-success"><i class="bi bi-check-lg"></i> Approve</button>
    </form>
    <button class="btn btn-icon btn-soft-danger" title="Decline" data-bs-toggle="modal" data-bs-target="#declineModal"
            data-action="{{ route('bookings.decline', $b) }}" data-method="PATCH" data-title="Decline: {{ $b->section }}"><i class="bi bi-x-lg"></i></button>
@elseif ($b->status === 'Booked')
    @if ($b->booking_date->isToday())
        <form method="POST" action="{{ route('bookings.time-in', $b) }}">
            @csrf @method('PATCH')
            <button class="btn btn-act btn-success"><i class="bi bi-box-arrow-in-right"></i> Time In</button>
        </form>
    @endif
    <a href="{{ route('bookings.edit', $b) }}" class="btn btn-icon btn-soft-primary" title="Edit booking"><i class="bi bi-pencil"></i></a>
    <div class="dropdown">
        <button class="btn btn-icon btn-soft-secondary" data-bs-toggle="dropdown" aria-label="More actions"><i class="bi bi-three-dots"></i></button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <form method="POST" action="{{ route('bookings.cancel', $b) }}"
                      data-confirm="The booking for {{ $b->section }} ({{ $b->scheduleLabel() }}) will be marked Cancelled and the time slot will be freed."
                      data-confirm-title="Cancel this booking?" data-confirm-ok="Mark Cancelled" data-confirm-variant="warning" data-confirm-icon="bi-x-circle">
                    @csrf @method('PATCH')
                    <button class="dropdown-item"><i class="bi bi-x-circle me-2"></i>Mark Cancelled</button>
                </form>
            </li>
            @if ($b->series_id)
                <li>
                    <form method="POST" action="{{ route('bookings.cancel', $b) }}"
                          data-confirm="This booking and every later booking of the weekly series for {{ $b->section }} will be marked Cancelled."
                          data-confirm-title="Cancel the rest of the series?" data-confirm-ok="Cancel series" data-confirm-variant="warning" data-confirm-icon="bi-arrow-repeat">
                        @csrf @method('PATCH')
                        <input type="hidden" name="scope" value="series">
                        <button class="dropdown-item"><i class="bi bi-arrow-repeat me-2"></i>Cancel this and later weeks</button>
                    </form>
                </li>
            @endif
            <li>
                <form method="POST" action="{{ route('bookings.no-show', $b) }}"
                      data-confirm="{{ $b->section }} did not arrive for {{ $b->scheduleLabel() }}. The time slot will be freed."
                      data-confirm-title="Mark as No-show?" data-confirm-ok="Mark No-show" data-confirm-variant="warning" data-confirm-icon="bi-person-x">
                    @csrf @method('PATCH')
                    <button class="dropdown-item"><i class="bi bi-person-x me-2"></i>Mark No-show</button>
                </form>
            </li>
            @if ($u->canDo('bookings', 'delete'))
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('bookings.destroy', $b) }}"
                          data-confirm="The booking for {{ $b->section }} will be moved to the recycle bin. The administrator can restore it."
                          data-confirm-title="Delete booking?" data-confirm-ok="Move to recycle bin" data-confirm-variant="danger">
                        @csrf @method('DELETE')
                        <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                    </form>
                </li>
            @endif
        </ul>
    </div>
@elseif ($b->status === 'In Use')
    @php $over = $b->isOverstaying(); @endphp
    <form method="POST" action="{{ route('bookings.time-out', $b) }}"
          data-confirm="{{ $b->section }} will be marked Completed, with Time Out recorded as now.{{ $over ? ' They are about '.$b->currentOverstayMinutes().' minute(s) past the scheduled end ('.$endLabel.'); this overstay will be saved to the record.' : ' Scheduled end: '.$endLabel.'.' }}"
          data-confirm-title="Record Time Out?" data-confirm-ok="Record Time Out"
          data-confirm-variant="{{ $over ? 'danger' : 'warning' }}" data-confirm-icon="{{ $over ? 'bi-alarm' : 'bi-box-arrow-right' }}">
        @csrf @method('PATCH')
        <button class="btn btn-act {{ $over ? 'btn-danger' : 'btn-warning' }}"><i class="bi bi-box-arrow-right"></i> Time Out</button>
    </form>
    <a href="{{ route('bookings.edit', $b) }}" class="btn btn-icon btn-soft-primary" title="Edit booking"><i class="bi bi-pencil"></i></a>
@else
    @if ($compact)
        <a href="{{ route('bookings.show', $b) }}" class="btn btn-act btn-soft-secondary"><i class="bi bi-eye"></i> View</a>
    @endif
    @if (! in_array($b->status, ['Declined'], true))
        <a href="{{ route('bookings.edit', $b) }}" class="btn btn-icon btn-soft-primary" title="Edit (correct the record)"><i class="bi bi-pencil"></i></a>
    @endif
    @if ($u->canDo('bookings', 'delete'))
        <form method="POST" action="{{ route('bookings.destroy', $b) }}"
              data-confirm="The booking for {{ $b->section }} will be moved to the recycle bin. The administrator can restore it."
              data-confirm-title="Delete booking?" data-confirm-ok="Move to recycle bin" data-confirm-variant="danger">
            @csrf @method('DELETE')
            <button class="btn btn-icon btn-soft-danger" title="Delete booking"><i class="bi bi-trash"></i></button>
        </form>
    @endif
@endif
</div>
