<?php

namespace Tests\Feature;

use App\Models\LabBooking;
use App\Models\LabClosure;
use Tests\TestCase;

/** The lab booking page is split into sub-tabs: Schedule, Requests, Closures (staff) and My requests (teachers). */
class BookingTabsTest extends TestCase
{
    private function request(array $overrides = []): LabBooking
    {
        return LabBooking::create($overrides + [
            'section' => '11-STEM B', 'teacher_in_charge' => 'Liza Santos', 'purpose' => 'Research paper encoding',
            'booking_date' => today()->addDay(), 'start_time' => '15:30', 'end_time' => '17:00',
            'number_of_students' => 22, 'status' => 'Requested',
        ]);
    }

    public function test_staff_see_each_tab_on_its_own_screen(): void
    {
        $c = $this->custodian();
        $this->request();
        LabClosure::create(['closure_date' => today()->addDays(5), 'reason' => 'Quarterly examination week']);

        // Schedule: no request table or closure list, just the tab badges.
        $this->actingAs($c)->get('/bookings')->assertOk()
            ->assertSee('Requests')->assertSee('Closures')
            ->assertDontSee('Research paper encoding')->assertDontSee('Quarterly examination week');

        $this->actingAs($c)->get('/bookings?tab=requests')->assertOk()
            ->assertSee('Research paper encoding')->assertSee('Approve');

        $this->actingAs($c)->get('/bookings?tab=closures')->assertOk()
            ->assertSee('Quarterly examination week')->assertSee('Close the lab');
    }

    public function test_empty_tabs_show_a_friendly_message(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->get('/bookings?tab=requests')->assertOk()->assertSee('No requests to review');
        $this->actingAs($c)->get('/bookings?tab=closures')->assertOk()->assertSee('No closures scheduled');
    }

    public function test_closure_on_the_viewed_day_is_shown_in_the_schedule(): void
    {
        LabClosure::create(['closure_date' => today(), 'reason' => 'Bonifacio Day']);
        $this->actingAs($this->custodian())->get('/bookings')->assertOk()->assertSee('Lab closed')->assertSee('Bonifacio Day');
    }

    public function test_teacher_sees_my_requests_tab_and_student_sees_no_tabs(): void
    {
        $teacher = $this->reporter('teacher');
        $this->request(['requested_by' => $teacher->id]);

        $this->actingAs($teacher)->get('/bookings')->assertOk()->assertSee('My requests');
        $this->actingAs($teacher)->get('/bookings?tab=mine')->assertOk()->assertSee('Withdraw');
        // Staff-only tabs fall back to the schedule.
        $this->actingAs($teacher)->get('/bookings?tab=requests')->assertOk()->assertDontSee('Waiting for your decision');

        $this->actingAs($this->reporter('student'))->get('/bookings')->assertOk()->assertDontSee('subtabs');
    }
}
