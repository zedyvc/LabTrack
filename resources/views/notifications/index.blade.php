@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="lt-page-title">Notifications</h1>
            <p class="lt-page-sub">Updates about your issue reports, booking requests, and assigned tasks.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
                <button class="btn btn-light btn-sm"><i class="bi bi-check2-all me-1"></i>Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" class="notif-item {{ $n->read_at ? '' : 'unread' }}">
                <span class="notif-icon bg-soft-{{ $n->data['variant'] ?? 'primary' }}"><i class="bi {{ $n->data['icon'] ?? 'bi-bell' }}"></i></span>
                <span class="flex-grow-1">
                    <span class="notif-title d-block">{{ $n->data['title'] ?? '' }}</span>
                    <span class="notif-body d-block">{{ $n->data['body'] ?? '' }}</span>
                </span>
                <span class="notif-time text-nowrap">{{ $n->created_at->format('M j, g:i A') }}</span>
            </a>
        @empty
            <div class="empty-state"><i class="bi bi-bell-slash"></i>No notifications yet.</div>
        @endforelse
        @if ($notifications->hasPages())
            <div class="card-body border-top py-2">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
