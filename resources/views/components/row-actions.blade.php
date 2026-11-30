{{--
    Row actions for tables: every action is an icon button (label in a tooltip).
    When the table no longer fits its width, public/js/app.js adds .ra-compact to the
    table wrapper and the icons fold into a single "⋯" menu with the same actions.

    <x-row-actions label="PC-001" :actions="[
        ['icon' => 'bi-pencil', 'label' => 'Edit', 'variant' => 'primary', 'modal' => '#equipmentModal', 'attrs' => ['data-action' => …, 'data-fill' => …]],
        ['icon' => 'bi-eye', 'label' => 'View', 'href' => route(…)],
        ['icon' => 'bi-trash', 'label' => 'Delete', 'variant' => 'danger', 'form' => route(…), 'method' => 'DELETE', 'confirm' => ['data-confirm' => …]],
        ['show' => false, …],   // skipped
    ]" />
    Keys: icon, label, variant (primary|success|danger|warning|secondary), solid (true = filled button),
          href | modal (+ attrs) | form (+ method, fields, confirm), target,
          show (false = not offered on this table at all),
          enabled (false = not possible for this row: shown greyed out and not clickable, so icons line up across rows),
          reason (tooltip explaining why a disabled action is unavailable).
--}}
@props(['actions' => [], 'label' => null])
@php
    $actions = array_values(array_filter($actions, fn ($a) => $a['show'] ?? true));
@endphp
@if ($actions)
    <div class="row-actions">
        <div class="actions ra-inline">
            @foreach ($actions as $a)
                @include('partials.row-action', ['a' => $a, 'mode' => 'icon'])
            @endforeach
        </div>
        <div class="dropdown ra-menu">
            <button type="button" class="btn btn-icon btn-soft-secondary" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Actions{{ $label ? ' for '.$label : '' }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                @foreach ($actions as $a)
                    @if (($a['variant'] ?? null) === 'danger' && ! $loop->first)<li><hr class="dropdown-divider"></li>@endif
                    <li>@include('partials.row-action', ['a' => $a, 'mode' => 'item'])</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
