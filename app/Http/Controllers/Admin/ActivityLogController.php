<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

/** Administrator: who changed what, and when. */
class ActivityLogController extends Controller
{
    public const FILTERS = ['user', 'subject', 'event', 'from', 'to', 'q'];

    public function __invoke(Request $request)
    {
        $filters = $request->only(self::FILTERS);

        $logs = ActivityLog::with('user')->filter($filters)
            ->latest('created_at')->latest('id')
            ->paginate(\App\Support\PerPage::from($request))->withQueryString();

        return view('admin.activity', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'events' => ActivityLog::query()->distinct()->orderBy('event')->pluck('event'),
        ]);
    }
}
