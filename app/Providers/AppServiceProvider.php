<?php

namespace App\Providers;

use App\Models\IssueReport;
use App\Models\LabBooking;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Badge counts, notifications and overstay alerts shown on every page.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            $view->with('nav', [
                'open_issues' => $user->canDo('issues', 'view')
                    ? IssueReport::visibleTo($user)->where('status', 'Reported')->count() : 0,
                'overdue_tasks' => $user->canDo('maintenance', 'view') ? MaintenanceTask::overdue()->count() : 0,
                'preventive_due' => $user->canDo('preventive', 'view')
                    ? PreventiveSchedule::onActiveEquipment()->due()->count() : 0,
                'overstaying' => $user->canDo('bookings', 'edit')
                    ? LabBooking::overstaying()->get() : collect(),
                'requests' => $user->canDo('bookings', 'edit')
                    ? LabBooking::where('status', 'Requested')->count() : 0,
                'unread' => $user->unreadNotifications()->count(),
                'notifications' => $user->notifications()->limit(8)->get(),
            ]);
        });
    }
}
