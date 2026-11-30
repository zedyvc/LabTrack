<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\LabClosure;
use App\Support\LabCapacity;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Booking rules (Chapter 3.4.1):
 *  - required: section, teacher in charge, date, start, end, at least one student;
 *  - end time must be later than start time;
 *  - no overlap with another active booking in the same lab on the same date;
 *  - not during a lab closure (holiday, exams, lab maintenance);
 *  - number of students ≤ laboratory capacity;
 *  - assigned computer units must be Working (or already assigned in this booking).
 */
class StoreLabBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $action = $this->route('booking') ? 'edit' : 'create';

        return (bool) $this->user()?->canDo('bookings', $action);
    }

    protected function prepareForValidation(): void
    {
        $students = collect($this->input('students', []))
            ->map(fn ($s) => [
                'name' => trim(preg_replace('/\s+/', ' ', (string) ($s['name'] ?? ''))),
                'equipment_id' => ($s['equipment_id'] ?? null) ?: null,
            ])
            ->filter(fn ($s) => $s['name'] !== '')
            ->values()
            ->all();

        $this->merge([
            'students' => $students,
            'section' => trim((string) $this->input('section')),
            'teacher_in_charge' => trim((string) $this->input('teacher_in_charge')),
            'start_time' => self::normalizeTime($this->input('start_time')),
            'end_time' => self::normalizeTime($this->input('end_time')),
            'lab_id' => $this->input('lab_id') ?: ($this->route('booking')?->lab_id ?? Lab::default()?->id),
        ]);
    }

    public function rules(): array
    {
        return [
            'lab_id' => ['required', Rule::exists('labs', 'id')],
            'section' => ['required', 'string', 'max:50'],
            'teacher_in_charge' => ['required', 'string', 'max:100'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'students' => ['required', 'array', 'min:1'],
            'students.*.name' => ['required', 'string', 'max:100'],
            'students.*.equipment_id' => ['nullable', 'integer', 'distinct', $this->assignableUnitRule()],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'repeat_weekly' => ['nullable', 'boolean'],
            'repeat_until' => ['nullable', 'required_if:repeat_weekly,1', 'date', 'after:booking_date',
                'before_or_equal:'.now()->addWeeks((int) config('labtrack.max_series_weeks'))->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'The end time must be later than the start time.',
            'students.required' => 'Enter at least one student name.',
            'students.min' => 'Enter at least one student name.',
            'students.*.equipment_id.distinct' => 'Each computer unit can be assigned to only one student.',
            'repeat_until.required_if' => 'Choose the last date of the weekly series.',
            'repeat_until.after' => 'The last date of the series must be after the first booking date.',
            'repeat_until.before_or_equal' => 'A weekly series can run for at most '.config('labtrack.max_series_weeks').' weeks.',
        ];
    }

    public function attributes(): array
    {
        return ['teacher_in_charge' => 'teacher in charge', 'booking_date' => 'date', 'students.*.equipment_id' => 'computer unit', 'lab_id' => 'laboratory'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['booking_date', 'start_time', 'end_time', 'lab_id'])) {
                return;
            }

            $booking = $this->route('booking');
            $labId = (int) $this->input('lab_id');
            $date = $this->date('booking_date')->toDateString();

            if ($message = self::slotProblem($date, $this->input('start_time'), $this->input('end_time'), $labId, $booking?->id)) {
                $v->errors()->add('start_time', $message);
            }

            $capacity = LabCapacity::current($labId);
            $count = count($this->input('students', []));
            if ($capacity > 0 && $count > $capacity) {
                $v->errors()->add('students', "The number of students ({$count}) exceeds the laboratory capacity ({$capacity}).");
            }
        }];
    }

    /** Why a slot cannot be booked (overlap or closure), or null when it is free. */
    public static function slotProblem(string $date, string $start, string $end, ?int $labId, ?int $ignoreId = null): ?string
    {
        $conflict = LabBooking::overlapping($date, $start, $end, $ignoreId, $labId)->orderBy('start_time')->first();
        if ($conflict) {
            return "The laboratory is already booked during this time ({$conflict->section}, {$conflict->scheduleLabel()}).";
        }

        $closure = LabClosure::blocking($date, $start, $end, $labId)->first();
        if ($closure) {
            return "The laboratory is closed on this date ({$closure->reason}, {$closure->timeLabel()}).";
        }

        return null;
    }

    /** Only Working computer units, except units already assigned in the booking being edited. */
    private function assignableUnitRule(): Closure
    {
        $booking = $this->route('booking');
        $alreadyAssigned = $booking ? $booking->students()->whereNotNull('equipment_id')->pluck('equipment_id')->all() : [];

        return function (string $attribute, mixed $value, Closure $fail) use ($alreadyAssigned) {
            if ($value === null || in_array((int) $value, $alreadyAssigned, true)) {
                return;
            }
            if (! Equipment::assignable()->whereKey($value)->exists()) {
                $fail('Only Working computer units can be assigned to a student.');
            }
        };
    }

    public static function normalizeTime(mixed $value): ?string
    {
        $value = trim((string) $value);

        // Accept "20:00:00" from some browsers and keep "H:i".
        if (preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', $value, $m)) {
            return str_pad($m[1], 2, '0', STR_PAD_LEFT).':'.$m[2];
        }

        return $value === '' ? null : $value;
    }
}
