<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingRequestRequest;
use App\Http\Requests\StoreLabBookingRequest;
use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\LabClosure;
use App\Models\Section;
use App\Support\LabCapacity;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LabBookingController extends Controller
{
    public const FILTERS = ['date', 'status', 'q', 'section', 'lab', 'from', 'to'];

    public function index(Request $request)
    {
        $user = $request->user();
        $canManage = $user->canDo('bookings', 'edit');
        $filters = $request->only(self::FILTERS) + ['date' => today()->toDateString()];

        try {
            $dateObj = $filters['date'] === 'all' ? null : Carbon::parse($filters['date']);
        } catch (\Throwable) {
            $dateObj = today();
        }
        $filters['date'] = $dateObj?->toDateString() ?? 'all';
        if (! $canManage) {
            unset($filters['q']);
        }
        $labId = ! empty($filters['lab']) ? (int) $filters['lab'] : null;

        $bookings = LabBooking::query()
            ->with('lab:id,name')
            ->withCount(['students as assigned_units_count' => fn ($q) => $q->whereNotNull('equipment_id')])
            ->filter($filters, $canManage)
            ->when(! $dateObj, fn ($q) => $q->orderByDesc('booking_date'))
            ->orderBy('start_time')
            ->paginate(\App\Support\PerPage::from($request))->withQueryString();

        $stats = [
            'today' => LabBooking::onDate(today())->inLab($labId)->whereIn('status', LabBooking::ACTIVE_STATUSES)->count(),
            'in_use' => LabBooking::where('status', 'In Use')->inLab($labId)->get(['section']),
            'overstay' => LabBooking::overstaying()->inLab($labId)->get(),
            'working_pcs' => Equipment::assignable()->inLab($labId)->count(),
            'total_pcs' => Equipment::where('type', 'Computer')->where('status', '!=', 'Archived')->inLab($labId)->count(),
        ];

        $myRequests = $user->canRequestBooking()
            ? LabBooking::where('requested_by', $user->id)->with('lab:id,name')
                ->where(fn ($q) => $q->whereDate('booking_date', '>=', today()->subDays(14)))
                ->orderByDesc('booking_date')->limit(10)->get()
            : collect();

        return view('bookings.index', [
            'bookings' => $bookings,
            'date' => $filters['date'],
            'dateObj' => $dateObj,
            'status' => $filters['status'] ?? null,
            'search' => trim((string) ($filters['q'] ?? '')),
            'section' => trim((string) ($filters['section'] ?? '')),
            'labFilter' => $labId,
            'stats' => $stats,
            'labs' => Lab::orderBy('id')->get(),
            'currentLab' => Lab::resolve($labId),
            'capacity' => LabCapacity::current($labId),
            'canManage' => $canManage,
            'pendingRequests' => $canManage ? LabBooking::where('status', 'Requested')->with(['requester', 'lab'])->orderBy('booking_date')->orderBy('start_time')->get() : collect(),
            'myRequests' => $myRequests,
            'closures' => LabClosure::with('lab')->upcoming()->limit(20)->get(),
        ]);
    }

    public function create(Request $request)
    {
        $start = now()->startOfHour();
        $end = $start->copy()->addHours(2);

        $section = $request->query('section') ? Section::where('name', $request->query('section'))->first() : null;

        $booking = new LabBooking([
            'section' => $section?->name,
            'teacher_in_charge' => $section?->teacher,
            'purpose' => $section?->subject,
            'lab_id' => Lab::resolve($request->query('lab'))?->id,
            'booking_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date'))
                ? $request->query('date') : today()->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $end->isSameDay($start) ? $end->format('H:i') : '23:59',
        ]);

        return view('bookings.form', $this->formData($booking));
    }

    public function store(StoreLabBookingRequest $request)
    {
        $first = $request->date('booking_date');
        $dates = [$first->copy()];
        if ($request->boolean('repeat_weekly') && $request->filled('repeat_until')) {
            $until = $request->date('repeat_until');
            for ($d = $first->copy()->addWeek(); $d->lte($until); $d->addWeek()) {
                $dates[] = $d->copy();
            }
        }

        $seriesId = count($dates) > 1 ? (string) Str::uuid() : null;
        $labId = (int) $request->input('lab_id');
        $skipped = [];

        $booking = DB::transaction(function () use ($request, $dates, $seriesId, $labId, &$skipped) {
            $firstBooking = null;
            foreach ($dates as $i => $date) {
                // The first date was validated by the form request; later dates are checked here.
                if ($i > 0 && ($problem = StoreLabBookingRequest::slotProblem($date->toDateString(), $request->input('start_time'), $request->input('end_time'), $labId))) {
                    $skipped[] = $date->format('M j').' – '.Str::before(Str::after($problem, '('), ')');

                    continue;
                }
                $booking = LabBooking::create(['booking_date' => $date->toDateString(), 'series_id' => $seriesId] + $this->bookingAttributes($request) + [
                    'recorded_by' => $request->user()->id,
                    'status' => 'Booked',
                ]);
                $this->syncStudents($booking, $request->input('students'));
                $firstBooking ??= $booking;
            }

            return $firstBooking;
        });

        $created = count($dates) - count($skipped);
        $message = $seriesId
            ? "{$created} weekly booking(s) saved for {$booking->section} ({$booking->scheduleLabel()})."
            : "Booking saved for {$booking->section} ({$booking->scheduleLabel()}) with {$booking->number_of_students} student(s).";

        $redirect = redirect()->route('bookings.show', $booking)->with('success', $message);
        if ($skipped) {
            $redirect->with('error', 'Skipped because the slot was taken or the lab is closed: '.implode('; ', $skipped).'.');
        }

        return $redirect;
    }

    public function show(Request $request, LabBooking $booking)
    {
        $booking->load(['students.equipment', 'recorder', 'requester', 'decider', 'lab']);

        return view('bookings.show', [
            'booking' => $booking,
            'canManage' => $request->user()->canDo('bookings', 'edit'),
            'seriesCount' => $booking->series_id ? LabBooking::where('series_id', $booking->series_id)->count() : 0,
        ]);
    }

    public function edit(LabBooking $booking)
    {
        $booking->load('students');

        return view('bookings.form', $this->formData($booking));
    }

    public function update(StoreLabBookingRequest $request, LabBooking $booking)
    {
        DB::transaction(function () use ($request, $booking) {
            $booking->update($this->bookingAttributes($request));
            $this->syncStudents($booking, $request->input('students'));
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking updated.');
    }

    public function timeIn(LabBooking $booking)
    {
        if ($booking->status !== 'Booked') {
            return back()->with('error', 'Time In can only be recorded for a Booked session.');
        }
        if (! $booking->booking_date->isToday()) {
            return back()->with('error', 'Time In can only be recorded on the booking date ('.$booking->booking_date->format('M j, Y').').');
        }

        $booking->update(['time_in' => now(), 'status' => 'In Use']);

        $message = "Time In recorded for {$booking->section} at ".now()->format('g:i A').'.';
        $stillInside = LabBooking::where('status', 'In Use')->inLab($booking->lab_id)->whereKeyNot($booking->id)->pluck('section');
        if ($stillInside->isNotEmpty()) {
            return back()->with('success', $message)
                ->with('error', 'Note: '.$stillInside->join(', ').' is still marked In Use. Record their Time Out when they leave.');
        }

        return back()->with('success', $message);
    }

    public function timeOut(LabBooking $booking)
    {
        if ($booking->status !== 'In Use' || ! $booking->time_in) {
            return back()->with('error', 'Time Out can only be recorded for a session that is In Use.');
        }

        $now = now();
        if ($now->lessThan($booking->time_in)) {
            return back()->with('error', 'Time Out cannot be earlier than Time In.');
        }

        $scheduledEnd = $booking->scheduledEnd();
        $overstay = max(0, (int) floor($scheduledEnd->diffInMinutes($now, false)));

        $booking->update([
            'time_out' => $now,
            'status' => 'Completed',
            'overstay_minutes' => $overstay,
        ]);

        return back()->with('success', "Time Out recorded for {$booking->section} at {$now->format('g:i A')}."
            .($overstay > 0 ? " Overstay: {$overstay} minute(s) past the scheduled end." : ''));
    }

    /** Cancel one booking, or (scope=series) this and every later booking of the weekly series. */
    public function cancel(Request $request, LabBooking $booking)
    {
        if ($request->input('scope') === 'series' && $booking->series_id) {
            if ($booking->status !== 'Booked') {
                return back()->with('error', 'Only a Booked session (before Time In) can be marked Cancelled.');
            }
            $later = LabBooking::where('series_id', $booking->series_id)->where('status', 'Booked')
                ->whereDate('booking_date', '>=', $booking->booking_date)->get();
            $later->each->update(['status' => 'Cancelled']);

            return back()->with('success', "{$later->count()} booking(s) in the weekly series for {$booking->section} were cancelled.");
        }

        return $this->closeBeforeTimeIn($booking, 'Cancelled');
    }

    public function noShow(LabBooking $booking)
    {
        return $this->closeBeforeTimeIn($booking, 'No-show');
    }

    /** Moves the booking to the recycle bin (the administrator can restore it). */
    public function destroy(LabBooking $booking)
    {
        $booking->delete();

        return redirect()->route('bookings.index')->with('success', 'Booking was moved to the recycle bin.');
    }

    /** Room capacity of a lab (blank = number of Working computers in it). */
    public function updateCapacity(Request $request)
    {
        $data = $request->validate([
            'lab_id' => ['nullable', Rule::exists('labs', 'id')],
            'lab_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $lab = Lab::resolve($data['lab_id'] ?? null);
        $lab->update(['capacity' => $data['lab_capacity'] ?? null]);

        return back()->with('success', isset($data['lab_capacity'])
            ? "Room capacity of {$lab->name} set to {$data['lab_capacity']} students."
            : "Room capacity of {$lab->name} cleared. The number of Working computer units will be used.");
    }

    /* ---------- Teacher requests ---------- */

    public function requestForm(Request $request)
    {
        abort_unless($request->user()->canRequestBooking(), 403);

        return view('bookings.request', [
            'labs' => Lab::active()->orderBy('id')->get(),
            'sections' => Section::orderBy('name')->pluck('name'),
            'closures' => LabClosure::with('lab')->upcoming()->limit(10)->get(),
        ]);
    }

    public function storeRequest(BookingRequestRequest $request)
    {
        $user = $request->user();
        $booking = LabBooking::create([
            'lab_id' => $request->input('lab_id'),
            'section' => $request->input('section'),
            'teacher_in_charge' => $user->name,
            'purpose' => $request->input('purpose'),
            'booking_date' => $request->date('booking_date')->toDateString(),
            'start_time' => $request->input('start_time'),
            'end_time' => $request->input('end_time'),
            'number_of_students' => (int) $request->input('number_of_students'),
            'remarks' => $request->input('remarks'),
            'status' => 'Requested',
            'requested_by' => $user->id,
        ]);

        Notify::staff(
            "Booking request from {$user->name}",
            "{$booking->section} · {$booking->booking_date->format('M j')} · {$booking->scheduleLabel()}",
            route('bookings.index', ['date' => $booking->booking_date->toDateString()]), 'bi-calendar-plus', 'accent'
        );

        return redirect()->route('bookings.index')->with('success', 'Your request was sent. The laboratory custodian will approve or decline it, and you will be notified.');
    }

    public function approve(Request $request, LabBooking $booking)
    {
        if ($booking->status !== 'Requested') {
            return back()->with('error', 'Only a pending request can be approved.');
        }
        if ($problem = StoreLabBookingRequest::slotProblem($booking->booking_date->toDateString(), $booking->start_time, $booking->end_time, $booking->lab_id, $booking->id)) {
            return back()->with('error', "Cannot approve: {$problem} Decline the request or ask the teacher for another time.");
        }

        $booking->update(['status' => 'Booked', 'decided_by' => $request->user()->id, 'recorded_by' => $request->user()->id,
            'decision_note' => $request->input('decision_note')]);
        Notify::user($booking->requester, 'Booking request approved',
            "{$booking->section} · {$booking->booking_date->format('M j')} · {$booking->scheduleLabel()}",
            route('bookings.index', ['date' => $booking->booking_date->toDateString()]), 'bi-calendar-check', 'success');

        return back()->with('success', "Request approved. {$booking->section} is booked for {$booking->booking_date->format('M j')}. Add the student names before Time In.");
    }

    public function decline(Request $request, LabBooking $booking)
    {
        if ($booking->status !== 'Requested') {
            return back()->with('error', 'Only a pending request can be declined.');
        }
        $data = $request->validate(['decision_note' => ['required', 'string', 'max:255']], [], ['decision_note' => 'reason']);

        $booking->update(['status' => 'Declined', 'decided_by' => $request->user()->id, 'decision_note' => $data['decision_note']]);
        Notify::user($booking->requester, 'Booking request declined',
            "{$booking->section} · {$booking->booking_date->format('M j')}: {$data['decision_note']}",
            route('bookings.index', ['date' => $booking->booking_date->toDateString()]), 'bi-calendar-x', 'danger');

        return back()->with('success', 'Request declined. The teacher was notified.');
    }

    /** A teacher may withdraw their own pending request. */
    public function withdraw(Request $request, LabBooking $booking)
    {
        abort_unless($booking->requested_by === $request->user()->id, 403);
        if ($booking->status !== 'Requested') {
            return back()->with('error', 'Only a pending request can be withdrawn.');
        }
        $booking->update(['status' => 'Cancelled']);

        return back()->with('success', 'Your request was withdrawn.');
    }

    /* ---------- Closures ---------- */

    public function storeClosure(Request $request)
    {
        $request->merge([
            'start_time' => StoreLabBookingRequest::normalizeTime($request->input('start_time')),
            'end_time' => StoreLabBookingRequest::normalizeTime($request->input('end_time')),
        ]);
        $data = $request->validateWithBag('closure', [
            'lab_id' => ['nullable', Rule::exists('labs', 'id')],
            'closure_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time', 'after:start_time'],
            'reason' => ['required', 'string', 'max:150'],
        ], [], ['closure_date' => 'date', 'lab_id' => 'laboratory']);

        $closure = LabClosure::create($data + ['created_by' => $request->user()->id]);
        $affected = LabBooking::whereIn('status', ['Booked', 'Requested'])
            ->when($closure->lab_id, fn ($q) => $q->inLab($closure->lab_id))
            ->whereDate('booking_date', $closure->closure_date)
            ->when(! $closure->isWholeDay(), fn ($q) => $q->where('start_time', '<', $closure->end_time)->where('end_time', '>', $closure->start_time))
            ->count();

        return back()->with('success', "Closure added for {$closure->closure_date->format('M j, Y')} ({$closure->timeLabel()}).")
            ->with($affected ? 'error' : 'info', $affected ? "{$affected} existing booking(s) fall within this closure. Review and cancel them if needed." : null);
    }

    public function destroyClosure(LabClosure $closure)
    {
        $closure->delete();

        return back()->with('success', 'Closure removed. The time slot can be booked again.');
    }

    private function closeBeforeTimeIn(LabBooking $booking, string $status)
    {
        if ($booking->status !== 'Booked') {
            return back()->with('error', "Only a Booked session (before Time In) can be marked {$status}.");
        }
        $booking->update(['status' => $status]);

        return back()->with('success', "Booking for {$booking->section} marked {$status}.");
    }

    private function bookingAttributes(StoreLabBookingRequest $request): array
    {
        return [
            'lab_id' => (int) $request->input('lab_id'),
            'section' => $request->input('section'),
            'teacher_in_charge' => $request->input('teacher_in_charge'),
            'purpose' => $request->input('purpose'),
            'booking_date' => $request->date('booking_date')->toDateString(),
            'start_time' => $request->input('start_time'),
            'end_time' => $request->input('end_time'),
            'remarks' => $request->input('remarks'),
            'number_of_students' => count($request->input('students')),
        ];
    }

    private function syncStudents(LabBooking $booking, array $students): void
    {
        $booking->students()->delete();
        foreach ($students as $student) {
            $booking->students()->create([
                'student_name' => $student['name'],
                'equipment_id' => $student['equipment_id'] ?: null,
            ]);
        }
        $booking->update(['number_of_students' => count($students)]);
    }

    private function formData(LabBooking $booking): array
    {
        $assigned = $booking->exists ? $booking->students->pluck('equipment_id')->filter()->all() : [];
        $labId = $booking->lab_id ?? Lab::default()?->id;
        $openIssueUnits = IssueReport::where('status', '!=', 'Resolved')->pluck('equipment_id')->flip();
        $defaultLabId = Lab::default()?->id;

        return [
            'booking' => $booking,
            'labs' => Lab::active()->orderBy('id')->get(),
            'units' => Equipment::where(fn ($q) => $q->assignable())
                ->orWhereIn('id', $assigned)
                ->orderBy('property_no')->get()
                ->each(function ($u) use ($openIssueUnits, $defaultLabId) {
                    $u->has_open_issue = isset($openIssueUnits[$u->id]);
                    $u->lab_key = $u->lab_id ?? $defaultLabId;
                }),
            'capacities' => Lab::orderBy('id')->get()->mapWithKeys(fn ($l) => [$l->id => LabCapacity::current($l->id)]),
            'capacity' => LabCapacity::current($labId),
            'rosters' => Section::rosterMap(),
            'sameDay' => $booking->booking_date
                ? LabBooking::onDate($booking->booking_date)->inLab($labId)->whereNotIn('status', LabBooking::FREE_STATUSES)
                    ->when($booking->exists, fn ($q) => $q->whereKeyNot($booking->id))
                    ->orderBy('start_time')->get()
                : collect(),
            'closuresOnDate' => $booking->booking_date
                ? LabClosure::whereDate('closure_date', $booking->booking_date)->where(fn ($q) => $q->whereNull('lab_id')->orWhere('lab_id', $labId))->get()
                : collect(),
        ];
    }
}
