<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\LabClosure;
use App\Models\MaintenanceTask;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Tests\TestCase;

/** Audit log, recycle bin, notifications, requests, closures, series, class lists, labs, forced password change. */
class Version2FeaturesTest extends TestCase
{
    private function booking(array $over = [], int $students = 3): array
    {
        return array_merge([
            'section' => '12-ICT A', 'teacher_in_charge' => 'Ms. Cruz', 'purpose' => 'Activity',
            'booking_date' => today()->addDay()->toDateString(), 'start_time' => '08:00', 'end_time' => '10:00',
            'students' => collect(range(1, $students))->map(fn ($i) => ['name' => "Student {$i}", 'equipment_id' => null])->all(),
        ], $over);
    }

    public function test_temporary_password_must_be_changed_first(): void
    {
        $this->seed(ProductionSeeder::class);
        $admin = User::where('username', 'admin')->first();
        $this->assertTrue($admin->must_change_password);

        $this->post('/login', ['login' => 'admin', 'password' => 'ChangeMe123!'])->assertRedirect('/password/change');
        $this->get('/dashboard')->assertRedirect('/password/change');

        $this->put('/password/change', ['current_password' => 'ChangeMe123!', 'password' => 'ChangeMe123!', 'password_confirmation' => 'ChangeMe123!'])
            ->assertSessionHasErrors('password');
        $this->put('/password/change', ['current_password' => 'ChangeMe123!', 'password' => 'NewSecret2026', 'password_confirmation' => 'NewSecret2026'])
            ->assertRedirect('/dashboard');

        $this->assertFalse($admin->fresh()->must_change_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_accounts_created_by_admin_get_a_temporary_password(): void
    {
        $this->actingAs($this->admin())->post('/access-control/users', [
            'name' => 'New Custodian', 'username' => 'newcust', 'role' => 'custodian', 'is_active' => '1', 'password' => 'temporary1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(User::where('username', 'newcust')->first()->must_change_password);
    }

    public function test_changes_are_written_to_the_activity_log(): void
    {
        $c = $this->custodian();
        $e = Equipment::factory()->create(['property_no' => 'PC-050', 'location' => 'Station 1']);

        $this->actingAs($c)->put("/equipment/{$e->id}", [
            'property_no' => 'PC-050', 'name' => $e->name, 'type' => 'Computer', 'status' => 'Working', 'location' => 'Station 9',
        ])->assertSessionHasNoErrors();

        $log = ActivityLog::where('subject_type', 'Equipment')->where('subject_id', $e->id)->where('event', 'updated')->firstOrFail();
        $this->assertSame($c->id, $log->user_id);
        $this->assertSame(['Station 1', 'Station 9'], $log->properties['changes']['location']);

        $this->actingAs($this->admin())->get('/admin/activity')->assertOk()->assertSee('PC-050');
        $this->actingAs($c)->get('/admin/activity')->assertForbidden();
    }

    public function test_deleted_records_go_to_the_recycle_bin_and_can_be_restored(): void
    {
        $c = $this->custodian();
        $issue = IssueReport::create(['equipment_id' => Equipment::factory()->create()->id, 'reporter_id' => $c->id, 'report_date' => today(), 'description' => 'Fan noise', 'status' => 'Reported']);

        $this->actingAs($c)->delete("/issues/{$issue->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($issue);
        $this->actingAs($c)->get('/issues')->assertDontSee('Fan noise');

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/recycle-bin')->assertOk()->assertSee('Fan noise');
        $this->actingAs($admin)->patch("/admin/recycle-bin/issues/{$issue->id}");
        $this->assertNotSoftDeleted($issue);

        $issue->delete();
        $this->actingAs($admin)->delete("/admin/recycle-bin/issues/{$issue->id}");
        $this->assertDatabaseMissing('issue_reports', ['id' => $issue->id]);
    }

    public function test_unusable_unit_is_marked_defective_and_cannot_be_assigned(): void
    {
        $reporter = $this->reporter('teacher');
        $pc = Equipment::factory()->create();

        $this->actingAs($reporter)->post('/issues', [
            'equipment_id' => $pc->id, 'report_date' => today()->toDateString(), 'description' => 'Will not boot', 'unit_unusable' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Defective', $pc->fresh()->status);
        $this->assertSame('High', IssueReport::first()->priority);

        $this->actingAs($this->custodian())->post('/bookings', $this->booking(['students' => [['name' => 'Juan', 'equipment_id' => $pc->id]]]))
            ->assertSessionHasErrors('students.0.equipment_id');
    }

    public function test_issue_cannot_be_resolved_while_its_task_is_open(): void
    {
        $c = $this->custodian();
        $e = Equipment::factory()->create();
        $issue = IssueReport::create(['equipment_id' => $e->id, 'reporter_id' => $c->id, 'report_date' => today(), 'description' => 'Broken', 'status' => 'In Progress']);
        $task = MaintenanceTask::create(['equipment_id' => $e->id, 'issue_report_id' => $issue->id, 'task' => 'Fix', 'status' => 'Pending']);

        $this->actingAs($c)->patch("/issues/{$issue->id}/status", ['status' => 'Resolved'])->assertSessionHas('error');
        $this->assertSame('In Progress', $issue->fresh()->status);

        // Deleting the only task returns the issue to "New".
        $this->actingAs($c)->delete("/maintenance/{$task->id}");
        $this->assertSame('Reported', $issue->fresh()->status);
    }

    public function test_comments_notify_the_other_side(): void
    {
        $reporter = $this->reporter();
        $c = $this->custodian();
        $issue = IssueReport::create(['equipment_id' => Equipment::factory()->create()->id, 'reporter_id' => $reporter->id, 'submitted_by' => $reporter->id, 'report_date' => today(), 'description' => 'Broken', 'status' => 'Reported']);

        $this->actingAs($c)->post("/issues/{$issue->id}/comments", ['body' => 'Please restart it once.'])->assertSessionHasNoErrors();
        $this->assertSame(1, $reporter->unreadNotifications()->count());
        $this->actingAs($reporter)->get("/issues/{$issue->id}")->assertSee('Please restart it once.');

        // Another reporter cannot comment on someone else's report.
        $this->actingAs($this->reporter())->post("/issues/{$issue->id}/comments", ['body' => 'x'])->assertForbidden();

        // Opening the notification marks it read.
        $n = $reporter->notifications()->first();
        $this->actingAs($reporter)->get("/notifications/{$n->id}/open")->assertRedirect();
        $this->assertSame(0, $reporter->fresh()->unreadNotifications()->count());
    }

    public function test_teacher_request_is_approved_by_custodian(): void
    {
        $teacher = $this->reporter('teacher');
        $student = $this->reporter('student');
        $c = $this->custodian();
        $payload = ['section' => '11-STEM B', 'purpose' => 'Research', 'booking_date' => today()->addDay()->toDateString(), 'start_time' => '13:00', 'end_time' => '15:00', 'number_of_students' => 20];

        $this->actingAs($student)->post('/bookings/request', $payload)->assertForbidden();
        $this->actingAs($teacher)->post('/bookings/request', $payload)->assertSessionHasNoErrors();

        $req = LabBooking::firstOrFail();
        $this->assertSame('Requested', $req->status);
        $this->assertSame($teacher->name, $req->teacher_in_charge);
        $this->assertSame(1, $c->unreadNotifications()->count());

        // A pending request does not block the slot until it is approved.
        $this->actingAs($c)->patch("/bookings/{$req->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('Booked', $req->fresh()->status);
        $this->assertSame(1, $teacher->unreadNotifications()->count());

        $this->actingAs($c)->post('/bookings', $this->booking(['start_time' => '14:00', 'end_time' => '16:00']))->assertSessionHasErrors('start_time');
    }

    public function test_closure_blocks_bookings_and_requests(): void
    {
        LabClosure::create(['closure_date' => today()->addDay(), 'reason' => 'Holiday']);

        $this->actingAs($this->custodian())->post('/bookings', $this->booking())->assertSessionHasErrors('start_time');
        $this->actingAs($this->reporter('teacher'))->post('/bookings/request', [
            'section' => 'X', 'purpose' => 'Y', 'booking_date' => today()->addDay()->toDateString(), 'start_time' => '08:00', 'end_time' => '09:00', 'number_of_students' => 5,
        ])->assertSessionHasErrors('start_time');
        $this->assertSame(0, LabBooking::count());
    }

    public function test_weekly_series_skips_conflicts_and_can_be_cancelled(): void
    {
        $c = $this->custodian();
        $first = today()->addDay();
        // Week 3 is already taken.
        $this->actingAs($c)->post('/bookings', $this->booking(['section' => 'Other', 'booking_date' => $first->copy()->addWeeks(2)->toDateString()]));

        $this->actingAs($c)->post('/bookings', $this->booking([
            'booking_date' => $first->toDateString(), 'repeat_weekly' => '1', 'repeat_until' => $first->copy()->addWeeks(3)->toDateString(),
        ]))->assertSessionHasNoErrors()->assertSessionHas('error');

        $series = LabBooking::where('section', '12-ICT A')->orderBy('booking_date')->get();
        $this->assertCount(3, $series);
        $this->assertCount(1, $series->pluck('series_id')->unique());

        $this->actingAs($c)->patch("/bookings/{$series[1]->id}/cancel", ['scope' => 'series']);
        $this->assertSame(['Booked', 'Cancelled', 'Cancelled'], LabBooking::where('section', '12-ICT A')->orderBy('booking_date')->pluck('status')->all());
    }

    public function test_class_list_is_offered_in_the_booking_form(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/class-lists', ['name' => '12-ICT A', 'teacher' => 'Ms. Cruz', 'students' => "Juan Dela Cruz\nAna Santos\n\nana santos"])
            ->assertSessionHasNoErrors();

        $section = Section::where('name', '12-ICT A')->firstOrFail();
        $this->assertSame(['Ana Santos', 'Juan Dela Cruz'], $section->students->pluck('name')->all());

        $this->actingAs($c)->get('/bookings/create?section=12-ICT+A')->assertOk()->assertSee('Juan Dela Cruz')->assertSee('id="section-pick"', false);
    }

    public function test_bookings_in_different_labs_do_not_conflict(): void
    {
        $c = $this->custodian();
        $lab2 = Lab::create(['name' => 'JHS Computer Laboratory', 'is_active' => true]);

        $this->actingAs($c)->post('/bookings', $this->booking())->assertSessionHasNoErrors();
        $this->actingAs($c)->post('/bookings', $this->booking(['section' => '11-STEM B', 'lab_id' => $lab2->id]))->assertSessionHasNoErrors();
        $this->actingAs($c)->post('/bookings', $this->booking(['section' => '11-ICT B']))->assertSessionHasErrors('start_time');

        $this->assertSame(2, LabBooking::count());
        $this->actingAs($c)->get('/bookings?date=all')->assertSee('JHS Computer Laboratory');
    }

    public function test_equipment_qr_code_and_workstation_grouping(): void
    {
        $c = $this->custodian();
        $pc = Equipment::factory()->create(['property_no' => 'PC-001']);
        $mon = Equipment::factory()->create(['property_no' => 'MON-001', 'type' => 'Monitor']);

        $this->actingAs($c)->put("/equipment/{$mon->id}", [
            'property_no' => 'MON-001', 'name' => 'Monitor', 'type' => 'Monitor', 'status' => 'Working', 'parent_id' => $pc->id,
            'acquisition_cost' => '5500', 'accountable_person' => 'Jose Dela Cruz',
        ])->assertSessionHasNoErrors();

        $this->assertSame($pc->id, $mon->fresh()->parent_id);
        $this->actingAs($c)->get("/equipment/{$pc->id}")->assertOk()->assertSee('MON-001')->assertSee('<svg', false);

        $svg = $this->actingAs($c)->get("/equipment/{$pc->id}/qr.svg");
        $svg->assertOk();
        $this->assertStringStartsWith('image/svg+xml', $svg->headers->get('content-type'));
        $this->actingAs($c)->get('/equipment/labels?ids[]='.$pc->id)->assertOk()->assertSee('PC-001');
    }

    public function test_overdue_tasks_are_flagged(): void
    {
        $e = Equipment::factory()->create();
        MaintenanceTask::create(['equipment_id' => $e->id, 'task' => 'Late job', 'status' => 'Scheduled', 'scheduled_date' => today()->subDays(3)]);
        MaintenanceTask::create(['equipment_id' => $e->id, 'task' => 'Future job', 'status' => 'Scheduled', 'scheduled_date' => today()->addDay()]);

        $this->assertSame(1, MaintenanceTask::overdue()->count());
        $this->actingAs($this->custodian())->get('/maintenance?status=overdue')->assertOk()->assertSee('Late job')->assertDontSee('Future job');
    }
}
