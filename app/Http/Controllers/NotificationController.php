<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** In-app notifications under the bell icon. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(\App\Support\PerPage::from($request));

        return view('notifications.index', compact('notifications'));
    }

    /** Marks one notification as read and opens the page it points to. */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Only follow links inside this application.
        return redirect(is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications were marked as read.');
    }
}
