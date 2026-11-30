@extends('layouts.app')
@section('title', 'Recycle Bin')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Recycle Bin</h1>
            <p class="lt-page-sub">Deleted issue reports, maintenance tasks, bookings, and preventive schedules. Restore anything deleted by mistake, or delete it permanently.</p>
        </div>
    </div>

    <div class="row g-3">
        @foreach ($groups as $g)
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="card-title-sm">{{ $g['label'] }}</h2>
                        <x-pill :variant="$g['items']->isEmpty() ? 'secondary' : 'warning'" class="pill-plain">{{ $g['items']->count() }}</x-pill>
                    </div>
                    @if ($g['items']->isEmpty())
                        <div class="empty-state py-4"><i class="bi bi-trash3"></i>Nothing here.</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($g['items'] as $it)
                                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <div class="overflow-hidden">
                                        <div class="fw-semibold small">{{ $it['title'] }}</div>
                                        <div class="cell-sub text-truncate">{{ $it['detail'] }}</div>
                                        <div class="cell-sub">Deleted {{ $it['deleted']->diffForHumans() }}</div>
                                    </div>
                                    <div class="actions">
                                        <form method="POST" action="{{ route('admin.trash.restore', [$g['key'], $it['id']]) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-act btn-soft-success"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.trash.destroy', [$g['key'], $it['id']]) }}"
                                              data-confirm="{{ $it['title'] }} will be deleted permanently. This cannot be undone."
                                              data-confirm-title="Delete permanently?" data-confirm-ok="Delete permanently" data-confirm-variant="danger">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-soft-danger" title="Delete permanently"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection
