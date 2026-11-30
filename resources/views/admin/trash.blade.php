@extends('layouts.app')
@section('title', 'Recycle Bin')

@php
    // Sub-tabs, same pattern as Lab booking: "All" plus one tab per kind of record.
    $tabs = ['all' => ['All', 'bi-trash3', $groups->sum(fn ($g) => $g['items']->count())]]
        + $groups->mapWithKeys(fn ($g) => [$g['key'] => [$g['label'], $g['icon'], $g['items']->count()]])->all();
    $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'all';

    $rows = ($tab === 'all' ? $groups : $groups->where('key', $tab))
        ->flatMap(fn ($g) => $g['items']->map(fn ($it) => $it + ['type' => $g['key'], 'typeLabel' => $g['singular'], 'icon' => $g['icon']]))
        ->sortByDesc(fn ($it) => $it['deleted'])->values();
@endphp

@section('content')
    <x-page-header title="Recycle bin" subtitle="Deleted records stay here until you restore them or delete them permanently." />

    <nav class="subtabs" aria-label="Recycle bin sections">
        @foreach ($tabs as $key => [$label, $icon, $count])
            <a href="{{ route('admin.trash', $key === 'all' ? [] : ['tab' => $key]) }}" class="{{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}
                @if ($count)<span class="tab-count">{{ $count }}</span>@endif
            </a>
        @endforeach
    </nav>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title-sm">{{ $tabs[$tab][0] === 'All' ? 'Everything deleted' : $tabs[$tab][0] }}</h2>
            <div class="card-sub">{{ $rows->count() }} item(s) · newest first</div>
        </div>
        @if ($rows->isEmpty())
            <div class="empty-state">
                <i class="bi bi-trash3" aria-hidden="true"></i>
                <p>The recycle bin is empty. Deleted {{ $tab === 'all' ? 'records' : strtolower($tabs[$tab][0]) }} will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-cards">
                    <thead><tr><th>Item</th>@if ($tab === 'all')<th>Type</th>@endif<th>Deleted</th><th class="text-center">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $it)
                        <tr>
                            <td class="cell-primary" style="max-width:420px">
                                <div class="fw-semibold">{{ $it['title'] }}</div>
                                <div class="cell-sub text-truncate">{{ $it['detail'] }}</div>
                            </td>
                            @if ($tab === 'all')
                                <td data-label="Type" class="text-nowrap"><i class="bi {{ $it['icon'] }} text-muted me-1" aria-hidden="true"></i>{{ $it['typeLabel'] }}</td>
                            @endif
                            <td data-label="Deleted" class="text-nowrap" title="{{ $it['deleted']->format('M j, Y g:i A') }}">{{ $it['deleted']->diffForHumans() }}</td>
                            <td class="text-center text-nowrap cell-actions">
                                <x-row-actions :label="$it['title']" :actions="[
                                    ['icon' => 'bi-arrow-counterclockwise', 'label' => 'Restore', 'variant' => 'success', 'form' => route('admin.trash.restore', [$it['type'], $it['id']]), 'method' => 'PATCH'],
                                    ['icon' => 'bi-trash3', 'label' => 'Delete permanently', 'variant' => 'danger', 'form' => route('admin.trash.destroy', [$it['type'], $it['id']]), 'method' => 'DELETE',
                                     'confirm' => ['data-confirm' => $it['title'].' will be deleted permanently. This cannot be undone.', 'data-confirm-title' => 'Delete permanently?', 'data-confirm-ok' => 'Delete permanently', 'data-confirm-variant' => 'danger']],
                                ]" />
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
