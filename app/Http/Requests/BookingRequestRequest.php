<?php

namespace App\Http\Requests;

use App\Models\Lab;
use App\Support\LabCapacity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** A teacher's request to use the laboratory; the custodian approves or declines it. */
class BookingRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canRequestBooking();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'section' => trim((string) $this->input('section')),
            'start_time' => StoreLabBookingRequest::normalizeTime($this->input('start_time')),
            'end_time' => StoreLabBookingRequest::normalizeTime($this->input('end_time')),
            'lab_id' => $this->input('lab_id') ?: Lab::default()?->id,
        ]);
    }

    public function rules(): array
    {
        return [
            'lab_id' => ['required', Rule::exists('labs', 'id')->where('is_active', true)],
            'section' => ['required', 'string', 'max:50'],
            'purpose' => ['required', 'string', 'max:255'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'number_of_students' => ['required', 'integer', 'min:1', 'max:500'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'The end time must be later than the start time.',
            'booking_date.after_or_equal' => 'Requests can only be made for today or a future date.',
        ];
    }

    public function attributes(): array
    {
        return ['booking_date' => 'date', 'number_of_students' => 'expected number of students', 'lab_id' => 'laboratory'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['booking_date', 'start_time', 'end_time', 'lab_id'])) {
                return;
            }
            $labId = (int) $this->input('lab_id');
            if ($message = StoreLabBookingRequest::slotProblem($this->date('booking_date')->toDateString(), $this->input('start_time'), $this->input('end_time'), $labId)) {
                $v->errors()->add('start_time', $message);
            }
            $capacity = LabCapacity::current($labId);
            if ($capacity > 0 && (int) $this->input('number_of_students') > $capacity) {
                $v->errors()->add('number_of_students', "The laboratory holds at most {$capacity} students.");
            }
        }];
    }
}
