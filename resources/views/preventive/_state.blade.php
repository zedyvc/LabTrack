@php
    $compact = $compact ?? false;
    $state = $p->dueState();
    $days = (int) today()->diffInDays($p->next_due, false);
    [$variant, $label] = match ($state) {
        'overdue' => ['danger', 'Overdue '.abs($days).' day'.(abs($days) === 1 ? '' : 's')],
        'today' => ['warning', 'Due today'],
        'soon' => ['info', 'Due in '.$days.' day'.($days === 1 ? '' : 's')],
        default => ['success', 'Scheduled'],
    };
    $u = auth()->user();
@endphp
<tr>
    <td>
        <a href="{{ route('equipment.show', $p->equipment) }}" class="fw-semibold text-decoration-none">{{ $p->equipment->property_no }}</a>
        <div class="cell-sub">{{ $p->equipment->name }}</div>
    </td>
    <td>{{ $p->task_type }}@unless ($compact)<div class="cell-sub">Every {{ $p->frequency_days }} day(s)</div>@endunless</td>
    @unless ($compact)
        <td>{{ $p->last_done?->format('M j, Y') ?? 'Never' }}</td>
    @endunless
    <td class="text-nowrap">{{ $p->next_due->format('M j, Y') }}</td>
    <td>
        <x-pill :variant="$variant">
            @if (in_array($state, ['overdue', 'today'], true))<i class="bi bi-bell-fill"></i>@endif
            {{ $label }}
        </x-pill>
    </td>
    @unless ($compact)
        <td class="text-center text-nowrap cell-actions">
            <x-row-actions :label="$p->equipment->property_no.' '.$p->task_type" :actions="[
                ['icon' => 'bi-check2-circle', 'label' => 'Mark done', 'variant' => 'success', 'show' => $u->canDo('preventive', 'edit'), 'modal' => '#doneModal',
                 'attrs' => ['data-action' => route('preventive.done', $p), 'data-method' => 'PATCH', 'data-title' => $p->task_type.' · '.$p->equipment->property_no, 'data-fill' => json_encode(['done_on' => today()->toDateString()])]],
                ['icon' => 'bi-pencil', 'label' => 'Edit', 'variant' => 'primary', 'show' => $u->canDo('preventive', 'edit'), 'modal' => '#scheduleModal',
                 'attrs' => ['data-action' => route('preventive.update', $p), 'data-method' => 'PUT', 'data-title' => 'Edit Preventive Schedule', 'data-submit' => 'Save Changes',
                             'data-fill' => json_encode(['equipment_id' => $p->equipment_id, 'task_type' => $p->task_type, 'frequency_days' => $p->frequency_days, 'last_done' => $p->last_done?->toDateString(), 'next_due' => $p->next_due->toDateString(), 'apply_type' => ''])]],
                ['icon' => 'bi-trash', 'label' => 'Delete', 'variant' => 'danger', 'show' => $u->canDo('preventive', 'delete'),
                 'form' => route('preventive.destroy', $p), 'method' => 'DELETE', 'confirm' => ['data-confirm' => 'The '.strtolower($p->task_type).' schedule for '.$p->equipment->property_no.' will be moved to the recycle bin and no more reminders will appear for it. Its completion log is kept.', 'data-confirm-title' => 'Delete schedule?', 'data-confirm-ok' => 'Delete', 'data-confirm-variant' => 'danger']],
            ]" />
        </td>
    @endunless
</tr>
