{{--
    Actions for one booking. Every booking shows the same icons in the same places
    (Time In/Out · Edit · Cancel · No-show · Delete); ones that do not apply are greyed out.
    Requests waiting for a decision show Approve · Decline instead.
    $compact = true in tables; the booking page also offers "Cancel this and later weeks" for a weekly series.
--}}
@php
    $u = auth()->user();
    $compact = $compact ?? false;
    $endLabel = \Illuminate\Support\Carbon::createFromFormat('H:i', $b->end_time)->format('g:i A');
    $over = $b->status === 'In Use' && $b->isOverstaying();
    $booked = $b->status === 'Booked';
    $closedReason = 'this booking is already '.strtolower($b->status);

    if ($b->status === 'Requested') {
        $actions = [
            ['icon' => 'bi-check-lg', 'label' => 'Approve', 'variant' => 'success', 'solid' => true, 'form' => route('bookings.approve', $b), 'method' => 'PATCH'],
            ['icon' => 'bi-x-lg', 'label' => 'Decline', 'variant' => 'danger', 'modal' => '#declineModal',
             'attrs' => ['data-action' => route('bookings.decline', $b), 'data-method' => 'PATCH', 'data-title' => "Decline: {$b->section}, {$b->booking_date->format('M j')}"]],
        ];
    } else {
        $actions = [
            // 1. Time In / Time Out (the main action)
            $b->status === 'In Use'
                ? ['icon' => 'bi-box-arrow-right', 'label' => 'Time Out', 'variant' => $over ? 'danger' : 'warning', 'solid' => true,
                   'form' => route('bookings.time-out', $b), 'method' => 'PATCH', 'confirm' => [
                       'data-confirm' => "{$b->section} will be marked Completed, with Time Out recorded as now.".($over
                           ? ' They are about '.$b->currentOverstayMinutes()." minute(s) past the scheduled end ({$endLabel}); this overstay will be saved to the record."
                           : " Scheduled end: {$endLabel}."),
                       'data-confirm-title' => 'Record Time Out?', 'data-confirm-ok' => 'Record Time Out',
                       'data-confirm-variant' => $over ? 'danger' : 'warning', 'data-confirm-icon' => $over ? 'bi-alarm' : 'bi-box-arrow-right']]
                : ['icon' => 'bi-box-arrow-in-right', 'label' => 'Time In', 'variant' => 'success', 'solid' => true,
                   'enabled' => $booked && $b->booking_date->isToday(),
                   'reason' => $booked ? 'available on '.$b->booking_date->format('M j') : $closedReason,
                   'form' => route('bookings.time-in', $b), 'method' => 'PATCH'],
            // 2. Edit
            ['icon' => 'bi-pencil', 'label' => in_array($b->status, ['Booked', 'In Use'], true) ? 'Edit booking' : 'Edit (correct the record)', 'variant' => 'primary',
             'enabled' => $b->status !== 'Declined', 'reason' => 'a declined request cannot be edited', 'href' => route('bookings.edit', $b)],
            // 3. Cancel
            ['icon' => 'bi-x-circle', 'label' => 'Mark cancelled', 'variant' => 'warning', 'enabled' => $booked,
             'reason' => $b->status === 'In Use' ? 'the class is already in the lab' : $closedReason,
             'form' => route('bookings.cancel', $b), 'method' => 'PATCH', 'confirm' => [
                 'data-confirm' => "The booking for {$b->section} ({$b->scheduleLabel()}) will be marked Cancelled and the time slot will be freed.",
                 'data-confirm-title' => 'Cancel this booking?', 'data-confirm-ok' => 'Mark Cancelled', 'data-confirm-variant' => 'warning', 'data-confirm-icon' => 'bi-x-circle']],
            // (booking page only) Cancel the rest of a weekly series
            ['icon' => 'bi-arrow-repeat', 'label' => 'Cancel this and later weeks', 'variant' => 'warning', 'show' => ! $compact && $booked && $b->series_id,
             'form' => route('bookings.cancel', $b), 'method' => 'PATCH', 'fields' => ['scope' => 'series'], 'confirm' => [
                 'data-confirm' => "This booking and every later booking of the weekly series for {$b->section} will be marked Cancelled.",
                 'data-confirm-title' => 'Cancel the rest of the series?', 'data-confirm-ok' => 'Cancel series', 'data-confirm-variant' => 'warning', 'data-confirm-icon' => 'bi-arrow-repeat']],
            // 4. No-show
            ['icon' => 'bi-person-x', 'label' => 'Mark no-show', 'variant' => 'secondary', 'enabled' => $booked,
             'reason' => $b->status === 'In Use' ? 'the class already timed in' : $closedReason,
             'form' => route('bookings.no-show', $b), 'method' => 'PATCH', 'confirm' => [
                 'data-confirm' => "{$b->section} did not arrive for {$b->scheduleLabel()}. The time slot will be freed.",
                 'data-confirm-title' => 'Mark as No-show?', 'data-confirm-ok' => 'Mark No-show', 'data-confirm-variant' => 'warning', 'data-confirm-icon' => 'bi-person-x']],
            // 5. Delete
            ['icon' => 'bi-trash', 'label' => 'Delete', 'variant' => 'danger', 'show' => $u->canDo('bookings', 'delete'),
             'enabled' => $b->status !== 'In Use', 'reason' => 'record Time Out first',
             'form' => route('bookings.destroy', $b), 'method' => 'DELETE', 'confirm' => [
                 'data-confirm' => "The booking for {$b->section} will be moved to the recycle bin. The administrator can restore it.",
                 'data-confirm-title' => 'Delete booking?', 'data-confirm-ok' => 'Move to recycle bin', 'data-confirm-variant' => 'danger']],
        ];
    }
@endphp
<x-row-actions :label="$b->section" :actions="$actions" />
