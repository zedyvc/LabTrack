<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabBookingRequest;
use App\Models\IssueReport;
use App\Models\LabBooking;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Administrator: restore deleted records, or delete them permanently. */
class RecycleBinController extends Controller
{
    /** URL key => [model class, label, one item, icon] */
    public const TYPES = [
        'issues' => [IssueReport::class, 'Issue reports', 'Issue report', 'bi-exclamation-triangle'],
        'tasks' => [MaintenanceTask::class, 'Maintenance tasks', 'Maintenance task', 'bi-tools'],
        'bookings' => [LabBooking::class, 'Lab bookings', 'Lab booking', 'bi-calendar3'],
        'schedules' => [PreventiveSchedule::class, 'Preventive schedules', 'Preventive schedule', 'bi-calendar-check'],
    ];

    public function index()
    {
        $groups = collect(self::TYPES)->map(fn ($def, $key) => [
            'key' => $key,
            'label' => $def[1],
            'singular' => $def[2],
            'icon' => $def[3],
            'items' => $def[0]::onlyTrashed()->latest('deleted_at')->limit(100)->get()->map(fn ($m) => $this->describe($key, $m)),
        ]);

        return view('admin.trash', compact('groups'));
    }

    public function restore(string $type, int $id)
    {
        $model = $this->find($type, $id);

        // A restored booking must not overlap a booking made after it was deleted.
        if ($model instanceof LabBooking && ! in_array($model->status, LabBooking::FREE_STATUSES, true)
            && ($problem = StoreLabBookingRequest::slotProblem($model->booking_date->toDateString(), $model->start_time, $model->end_time, $model->lab_id, $model->id))) {
            return back()->with('error', "Cannot restore this booking: {$problem}");
        }

        $model->restore();

        return back()->with('success', $this->describe($type, $model)['title'].' was restored.');
    }

    public function destroy(string $type, int $id)
    {
        $model = $this->find($type, $id);
        $title = $this->describe($type, $model)['title'];

        if ($model instanceof IssueReport && $model->photo_path) {
            Storage::disk('local')->delete($model->photo_path);
        }
        $model->forceDelete();

        return back()->with('success', $title.' was permanently deleted.');
    }

    private function find(string $type, int $id)
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type][0]::onlyTrashed()->findOrFail($id);
    }

    private function describe(string $type, $m): array
    {
        return match ($type) {
            'issues' => ['id' => $m->id, 'title' => "Issue #{$m->id}", 'detail' => ($m->equipment?->property_no ?? '').' – '.Str::limit($m->description, 70), 'deleted' => $m->deleted_at],
            'tasks' => ['id' => $m->id, 'title' => "Task #{$m->id}", 'detail' => ($m->equipment?->property_no ?? '').' – '.Str::limit($m->task, 70), 'deleted' => $m->deleted_at],
            'bookings' => ['id' => $m->id, 'title' => "Booking {$m->section}", 'detail' => $m->booking_date->format('M j, Y').' · '.$m->scheduleLabel().' · '.$m->status, 'deleted' => $m->deleted_at],
            'schedules' => ['id' => $m->id, 'title' => "{$m->task_type} schedule", 'detail' => ($m->equipment?->property_no ?? '').' · every '.$m->frequency_days.' days', 'deleted' => $m->deleted_at],
        };
    }
}
