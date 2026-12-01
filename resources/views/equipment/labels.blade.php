<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Labels · LabTrack</title>
    @include('partials.theme-init')
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=13">
</head>
<body>
<div class="labels-shell">
    <div class="labels-bar">
        <div class="me-auto">
            <div class="fw-bold">QR equipment labels</div>
            <div class="small text-muted">{{ $items->count() }} label(s). Print on A4 sticker paper or plain paper, cut, and stick on each unit. Scanning a label opens the unit's page.</div>
        </div>
        <a href="{{ url()->previous() }}" class="btn btn-sm btn-light">Close</a>
        <button onclick="window.print()" class="btn btn-sm btn-primary"><i class="bi bi-printer me-1"></i>Print labels</button>
        @if ($localWarning)
            <div class="alert alert-warning small py-2 mb-0 w-100">
                <i class="bi bi-exclamation-triangle me-1"></i>These labels point to <b>{{ url('/') }}</b>, which phones cannot open.
                Open LabTrack using this computer's network address (for example <code>http://192.168.1.10:8000</code>) before printing,
                or set <code>LABTRACK_PUBLIC_URL</code> in the <code>.env</code> file.
            </div>
        @endif
    </div>

    <div class="labels-sheet">
        @forelse ($items as $it)
            <div class="qr-label">
                {!! $it['qr'] !!}
                <div class="overflow-hidden">
                    <div class="school">{{ config('labtrack.school_name') }}</div>
                    <div class="pno">{{ $it['e']->property_no }}</div>
                    <div class="meta">{{ $it['e']->name }}</div>
                    <div class="meta">{{ $it['e']->serial_no ? 'S/N '.$it['e']->serial_no : '' }}</div>
                    <div class="meta">{{ $it['e']->location }}</div>
                </div>
            </div>
        @empty
            <div class="p-4 text-center text-muted" style="grid-column: 1 / -1">No equipment matches the current filter.</div>
        @endforelse
    </div>
</div>
</body>
</html>
