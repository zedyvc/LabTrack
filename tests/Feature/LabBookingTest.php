<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\LabBooking;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LabBookingTest extends TestCase
{
    private function payload(array $over = [], int $students = 20): array
    {
        return array_merge([
            'section' => '12-ICT A',
            'teacher_in_charge' => 'Ms. Cruz',
            'purpose' => 'Programming activity',
            'booking_date' => today()->toDateString(),
            'start_time' => '20:00',
            'end_time' => '22:00',
            'students' => collect(range(1, $students))->map(fn ($i) => ['name' => "Student {$i}", 'equipment_id' => null])->all(),
        ], $over);
    }

    /** TC-11 */
    public function test_booking_is_saved_with_automatic_student_count(): void
    {
        $this->actingAs($this->custodian())->post('/bookings', $this->payload())->assertSessionHasNoErrors();

        $b = LabBooking::firstOrFail();
        $this->assertSame('Booked', $b->status);
        $this->assertSame(20, $b->number_of_students);
        $this->assertSame(20, $b->students()->count());
    }

    public function test_blank_student_rows_are_ignored_in_count(): void
    {
        $p = $this->payload([], 3);
        $p['students'][] = ['name' => '   ', 'equipment_id' => null];

        $this->actingAs($this->custodian())->post('/bookings', $p)->assertSessionHasNoErrors();
        $this->assertSame(3, LabBooking::first()->number_of_students);
    }

    /** TC-12 */
    public function test_overlapping_booking_is_rejected(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload());

        $this->actingAs($c)->post('/bookings', $this->payload(['section' => '11-STEM B', 'start_time' => '21:00', 'end_time' => '23:00']))
            ->assertSessionHasErrors(['start_time' => 'The laboratory is already booked during this time (12-ICT A, 8:00 PM – 10:00 PM).']);
        $this->assertSame(1, LabBooking::count());
    }

    /** TC-13 */
    public function test_back_to_back_booking_is_accepted(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload());
        $this->actingAs($c)->post('/bookings', $this->payload(['section' => '11-STEM B', 'start_time' => '22:00', 'end_time' => '23:00']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, LabBooking::count());
    }

    public function test_cancelled_bookings_do_not_block_the_slot(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload());
        $first = LabBooking::first();
        $this->actingAs($c)->patch("/bookings/{$first->id}/cancel");

        $this->actingAs($c)->post('/bookings', $this->payload(['section' => '11-STEM B']))->assertSessionHasNoErrors();
    }

    public function test_editing_a_booking_does_not_conflict_with_itself(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload());
        $b = LabBooking::first();

        $this->actingAs($c)->put("/bookings/{$b->id}", $this->payload(['end_time' => '21:30'], 5))->assertSessionHasNoErrors();
        $this->assertSame('21:30', $b->fresh()->end_time);
        $this->assertSame(5, $b->fresh()->number_of_students);
    }

    /** TC-14 */
    public function test_end_time_must_be_after_start_time(): void
    {
        $this->actingAs($this->custodian())->post('/bookings', $this->payload(['start_time' => '22:00', 'end_time' => '20:00']))
            ->assertSessionHasErrors(['end_time' => 'The end time must be later than the start time.']);
    }

    /** TC-15 */
    public function test_at_least_one_student_is_required(): void
    {
        $this->actingAs($this->custodian())->post('/bookings', $this->payload(['students' => [['name' => '', 'equipment_id' => null]]]))
            ->assertSessionHasErrors('students');
    }

    public function test_student_count_cannot_exceed_capacity(): void
    {
        Lab::default()->update(['capacity' => 10]);
        $this->actingAs($this->custodian())->post('/bookings', $this->payload([], 11))->assertSessionHasErrors('students');
        $this->actingAs($this->custodian())->post('/bookings', $this->payload([], 10))->assertSessionHasNoErrors();
    }

    public function test_capacity_defaults_to_working_computers(): void
    {
        Equipment::factory()->count(3)->create();
        Equipment::factory()->status('Defective')->create();

        $this->actingAs($this->custodian())->post('/bookings', $this->payload([], 4))->assertSessionHasErrors('students');
        $this->actingAs($this->custodian())->post('/bookings', $this->payload([], 3))->assertSessionHasNoErrors();
    }

    /** TC-16, TC-17 */
    public function test_time_in_and_time_out(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 19:58'));
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload());
        $b = LabBooking::first();

        $this->actingAs($c)->patch("/bookings/{$b->id}/time-in");
        $b->refresh();
        $this->assertSame('In Use', $b->status);
        $this->assertSame('2026-11-30 19:58', $b->time_in->format('Y-m-d H:i'));

        $this->travelTo(Carbon::parse('2026-11-30 21:45'));
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-out");
        $b->refresh();
        $this->assertSame('Completed', $b->status);
        $this->assertSame('2026-11-30 21:45', $b->time_out->format('Y-m-d H:i'));
        $this->assertSame(0, $b->overstay_minutes);
    }

    public function test_time_out_requires_in_use_and_time_in_requires_booking_date(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload(['booking_date' => today()->addDay()->toDateString()]));
        $b = LabBooking::first();

        $this->actingAs($c)->patch("/bookings/{$b->id}/time-out")->assertSessionHas('error');
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-in")->assertSessionHas('error');
        $this->assertSame('Booked', $b->fresh()->status);
    }

    public function test_no_show_only_before_time_in(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 20:00'));
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload());
        $b = LabBooking::first();
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-in");

        $this->actingAs($c)->patch("/bookings/{$b->id}/no-show")->assertSessionHas('error');
        $this->assertSame('In Use', $b->fresh()->status);
    }

    /** TC-18 */
    public function test_reporter_cannot_create_bookings_but_can_view_schedule(): void
    {
        $r = $this->reporter();
        $this->actingAs($r)->get('/bookings')->assertOk()->assertDontSee('New Booking');
        $this->actingAs($r)->get('/bookings/create')->assertForbidden();
        $this->actingAs($r)->post('/bookings', $this->payload())->assertForbidden();
        $this->assertSame(0, LabBooking::count());
    }

    /** TC-19 */
    public function test_only_working_units_can_be_assigned(): void
    {
        $broken = Equipment::factory()->status('Under Repair')->create();
        $ok = Equipment::factory()->create();

        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload(['students' => [['name' => 'Juan', 'equipment_id' => $broken->id]]]))
            ->assertSessionHasErrors('students.0.equipment_id');

        $this->actingAs($c)->post('/bookings', $this->payload(['students' => [['name' => 'Juan', 'equipment_id' => $ok->id]]]))
            ->assertSessionHasNoErrors();
    }

    public function test_same_unit_cannot_be_given_to_two_students(): void
    {
        $pc = Equipment::factory()->create();
        $this->actingAs($this->custodian())->post('/bookings', $this->payload(['students' => [
            ['name' => 'Juan', 'equipment_id' => $pc->id], ['name' => 'Ana', 'equipment_id' => $pc->id],
        ]]))->assertSessionHasErrors('students.1.equipment_id');
    }

    /** TC-25 */
    public function test_last_used_by_shows_latest_student(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 13:00'));
        $pc = Equipment::factory()->create(['property_no' => 'PC-014']);
        Lab::default()->update(['capacity' => 40]);
        $c = $this->custodian();

        $this->actingAs($c)->post('/bookings', $this->payload([
            'booking_date' => '2026-11-27', 'start_time' => '13:00', 'end_time' => '15:00',
            'students' => [['name' => 'Juan Dela Cruz', 'equipment_id' => $pc->id], ['name' => 'Ana Santos', 'equipment_id' => null]],
        ]))->assertSessionHasNoErrors();
        $b = LabBooking::first();
        $this->travelTo(Carbon::parse('2026-11-27 13:04'));
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-in");
        $this->travelTo(Carbon::parse('2026-11-27 15:20'));
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-out");

        $last = $pc->lastUse();
        $this->assertSame('Juan Dela Cruz', $last->student_name);
        $this->assertSame('12-ICT A', $last->section);

        $this->actingAs($c)->get("/equipment/{$pc->id}")
            ->assertSee('Juan Dela Cruz · 12-ICT A')->assertSee('1:04 PM')->assertSee('3:20 PM');
    }

    /** TC-26 */
    public function test_unit_never_used_shows_no_recorded_use(): void
    {
        $pc = Equipment::factory()->create();
        $this->assertNull($pc->lastUse());
        $this->actingAs($this->custodian())->get("/equipment/{$pc->id}")->assertSee('No recorded use yet');
    }

    /** TC-27, TC-28 */
    public function test_overstay_is_flagged_and_saved_on_time_out(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:55'));
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload(['start_time' => '13:00', 'end_time' => '15:00']));
        $b = LabBooking::first();
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-in");

        $this->travelTo(Carbon::parse('2026-11-30 15:10'));
        $this->assertSame(1, LabBooking::overstaying()->count());
        $this->assertSame(10, $b->fresh()->currentOverstayMinutes());
        $this->actingAs($c)->get('/bookings')->assertSee('OVERSTAY +10m');
        $this->actingAs($c)->get('/dashboard')->assertSee('Overstay alert (1)');

        $this->travelTo(Carbon::parse('2026-11-30 15:20'));
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-out");
        $b->refresh();
        $this->assertSame('Completed', $b->status);
        $this->assertSame(20, $b->overstay_minutes);
        $this->assertSame(0, LabBooking::overstaying()->count());
    }

    /** TC-29 */
    public function test_time_out_before_end_has_zero_overstay(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 13:00'));
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload(['start_time' => '13:00', 'end_time' => '15:00']));
        $b = LabBooking::first();
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-in");

        $this->travelTo(Carbon::parse('2026-11-30 14:50'));
        $this->assertSame(0, LabBooking::overstaying()->count());
        $this->actingAs($c)->patch("/bookings/{$b->id}/time-out");
        $this->assertSame(0, $b->fresh()->overstay_minutes);
    }

    /** TC-20 */
    public function test_lab_usage_report_lists_sessions_and_students(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/bookings', $this->payload([], 2));

        $csv = $this->actingAs($c)->get('/exports/lab-usage?format=csv&from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('12-ICT A', $csv);
        $this->assertStringContainsString('Student 1', $csv);
        $this->assertStringContainsString('20:00', $csv);

        $this->actingAs($c)->get('/exports/lab-usage?format=pdf&date='.today()->toDateString())->assertOk();
    }
}
