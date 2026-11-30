<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\PreventiveLog;
use App\Models\PreventiveSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PreventiveScheduleController extends Controller
{
    public const FILTERS = ['q', 'filter', 'view', 'from', 'to'];

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTERS);
        $view = ($filters['view'] ?? '') === 'log' ? 'log' : 'schedules';

        $schedules = $view === 'schedules'
            ? PreventiveSchedule::with('equipment')->filter($filters)->orderBy('next_due')->paginate(\App\Support\PerPage::from($request))->withQueryString()
            : null;
        $logs = $view === 'log'
            ? PreventiveLog::with(['equipment', 'doneBy'])->filter($filters)->latest('done_on')->latest('id')->paginate(\App\Support\PerPage::from($request))->withQueryString()
            : null;

        return view('preventive.index', [
            'view' => $view,
            'schedules' => $schedules,
            'logs' => $logs,
            'filter' => $filters['filter'] ?? 'all',
            'search' => trim((string) ($filters['q'] ?? '')),
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'dueCount' => PreventiveSchedule::onActiveEquipment()->due()->count(),
            'equipmentOptions' => Equipment::selectable()->orderBy('property_no')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Apply to one unit or to every non-archived unit of a type.
        $targets = $request->filled('apply_type')
            ? Equipment::selectable()->where('type', $request->input('apply_type'))->pluck('id')
            : collect([$data['equipment_id']]);

        foreach ($targets as $equipmentId) {
            PreventiveSchedule::create(['equipment_id' => $equipmentId] + $data);
        }

        return back()->with('success', $targets->count().' preventive schedule(s) added.');
    }

    public function update(Request $request, PreventiveSchedule $schedule)
    {
        $schedule->update($this->validated($request));

        return back()->with('success', 'Preventive schedule updated.');
    }

    public function markDone(Request $request, PreventiveSchedule $schedule)
    {
        $data = $request->validateWithBag('done', [
            'done_on' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $schedule->markDone(
            ! empty($data['done_on']) ? Carbon::parse($data['done_on']) : null,
            $request->user()->id,
            $data['notes'] ?? null,
        );

        return back()->with('success', "{$schedule->task_type} for {$schedule->equipment->property_no} recorded in the log. Next due: {$schedule->next_due->format('M j, Y')}.");
    }

    public function destroy(PreventiveSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('success', 'Preventive schedule was moved to the recycle bin. Its completion log is kept.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validateWithBag('schedule', [
            'equipment_id' => [
                Rule::requiredIf(! $request->filled('apply_type')), 'nullable',
                Rule::exists('equipment', 'id')->where(fn ($q) => $q->where('status', '!=', 'Archived')),
            ],
            'apply_type' => ['nullable', Rule::in(Equipment::TYPES)],
            'task_type' => ['required', 'string', 'max:100'],
            'frequency_days' => ['required', 'integer', 'min:1', 'max:730'],
            'last_done' => ['nullable', 'date', 'before_or_equal:today'],
            'next_due' => ['nullable', 'date'],
        ], [], ['equipment_id' => 'equipment', 'frequency_days' => 'frequency']);

        // next_due defaults to last_done + frequency (or today if never done).
        if (empty($data['next_due'])) {
            $base = ! empty($data['last_done']) ? Carbon::parse($data['last_done']) : today();
            $data['next_due'] = ! empty($data['last_done'])
                ? $base->copy()->addDays((int) $data['frequency_days'])->toDateString()
                : $base->toDateString();
        }
        unset($data['apply_type']);

        return $data;
    }
}
