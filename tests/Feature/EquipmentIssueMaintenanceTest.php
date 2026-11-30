<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\MaintenanceTask;
use App\Models\PreventiveSchedule;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentIssueMaintenanceTest extends TestCase
{
    private function equipmentPayload(array $over = []): array
    {
        return array_merge([
            'property_no' => 'PC-100', 'name' => 'Dell Desktop', 'type' => 'Computer', 'brand_model' => 'Dell OptiPlex',
            'serial_no' => 'SN100', 'date_acquired' => '2024-06-10', 'location' => 'Station 1', 'status' => 'Working',
        ], $over);
    }

    public function test_custodian_can_add_and_edit_equipment(): void
    {
        $c = $this->custodian();
        $this->actingAs($c)->post('/equipment', $this->equipmentPayload())->assertSessionHasNoErrors();

        $e = Equipment::where('property_no', 'PC-100')->firstOrFail();
        $this->actingAs($c)->put("/equipment/{$e->id}", $this->equipmentPayload(['location' => 'Station 9']))->assertSessionHasNoErrors();
        $this->assertSame('Station 9', $e->fresh()->location);
    }

    /** TC-05 */
    public function test_duplicate_property_number_is_rejected(): void
    {
        Equipment::factory()->create(['property_no' => 'PC-100']);

        $this->actingAs($this->custodian())->post('/equipment', $this->equipmentPayload())
            ->assertSessionHasErrors('property_no');
        $this->assertSame(1, Equipment::count());
    }

    public function test_search_finds_equipment(): void
    {
        Equipment::factory()->create(['property_no' => 'PC-777', 'name' => 'Unique Lenovo']);
        Equipment::factory()->create(['property_no' => 'PC-888', 'name' => 'Other']);

        $this->actingAs($this->reporter())->get('/equipment?q=Lenovo')
            ->assertOk()->assertSee('PC-777')->assertDontSee('PC-888');
    }

    /** TC-06 */
    public function test_archived_unit_cannot_be_selected_for_reports_tasks_or_bookings(): void
    {
        $c = $this->custodian();
        $e = Equipment::factory()->create();

        // The reason is required when archiving.
        $this->actingAs($c)->patch("/equipment/{$e->id}/archive")->assertSessionHasErrors('disposal_reason', null, 'archive');
        $this->actingAs($c)->patch("/equipment/{$e->id}/archive", [
            'disposal_reason' => 'Unserviceable / condemned', 'disposed_at' => today()->toDateString(), 'disposal_reference' => 'IIRUP-1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Archived', $e->fresh()->status);
        $this->assertSame('IIRUP-1', $e->fresh()->disposal_reference);

        $this->actingAs($c)->post('/issues', [
            'equipment_id' => $e->id, 'reporter_id' => $c->id, 'report_date' => today()->toDateString(),
            'description' => 'Broken', 'status' => 'Reported',
        ])->assertSessionHasErrors('equipment_id', null, 'issue');

        $this->actingAs($c)->post('/maintenance', [
            'equipment_id' => $e->id, 'task' => 'Fix', 'status' => 'Pending',
        ])->assertSessionHasErrors('equipment_id', null, 'task');

        $this->actingAs($c)->post('/bookings', [
            'section' => '12-ICT A', 'teacher_in_charge' => 'Ms. Cruz', 'booking_date' => today()->toDateString(),
            'start_time' => '08:00', 'end_time' => '09:00', 'students' => [['name' => 'Juan', 'equipment_id' => $e->id]],
        ])->assertSessionHasErrors('students.0.equipment_id');
    }

    /** TC-07 */
    public function test_reporter_submits_issue_with_photo(): void
    {
        Storage::fake('local');
        $reporter = $this->reporter();
        $e = Equipment::factory()->create();

        $this->actingAs($reporter)->post('/issues', [
            'equipment_id' => $e->id, 'report_date' => today()->toDateString(),
            'description' => 'Monitor has no display',
            // A real 1x1 PNG (UploadedFile::fake()->image() would need the GD extension).
            'photo' => UploadedFile::fake()->createWithContent('broken.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
            )),
            // A reporter cannot set another reporter or status; these are ignored.
            'reporter_id' => 999, 'status' => 'Resolved',
        ])->assertSessionHasNoErrors();

        $issue = IssueReport::firstOrFail();
        $this->assertSame('Reported', $issue->status);
        $this->assertSame($reporter->id, $issue->reporter_id);
        Storage::disk('local')->assertExists($issue->photo_path);
        $this->actingAs($reporter)->get("/issues/{$issue->id}/photo")->assertOk();
    }

    public function test_staff_must_pick_an_active_reporter_account(): void
    {
        $c = $this->custodian();
        $inactive = User::factory()->inactive()->create();
        $e = Equipment::factory()->create();

        $this->actingAs($c)->post('/issues', [
            'equipment_id' => $e->id, 'reporter_id' => $inactive->id, 'report_date' => today()->toDateString(),
            'description' => 'x', 'status' => 'Reported',
        ])->assertSessionHasErrors('reporter_id', null, 'issue');
    }

    /** TC-08 */
    public function test_reporter_cannot_view_another_users_report(): void
    {
        $owner = $this->reporter();
        $other = $this->reporter();
        $issue = IssueReport::create([
            'equipment_id' => Equipment::factory()->create()->id, 'reporter_id' => $owner->id, 'submitted_by' => $owner->id,
            'report_date' => today(), 'description' => 'Secret problem text', 'status' => 'Reported',
        ]);

        $this->actingAs($other)->get("/issues/{$issue->id}")->assertForbidden();
        $this->actingAs($other)->get('/issues')->assertDontSee('Secret problem text');
        $this->actingAs($owner)->get('/issues')->assertSee('Secret problem text');
    }

    /** TC-09 */
    public function test_completing_task_saves_history_and_resolves_issue(): void
    {
        $c = $this->custodian();
        $e = Equipment::factory()->create();
        $issue = IssueReport::create(['equipment_id' => $e->id, 'reporter_id' => $c->id, 'report_date' => today(), 'description' => 'Broken', 'status' => 'Reported']);

        $this->actingAs($c)->post('/maintenance', [
            'equipment_id' => $e->id, 'issue_report_id' => $issue->id, 'task' => 'Repair', 'status' => 'In Progress', 'assigned_to' => $c->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Under Repair', $e->fresh()->status);
        $this->assertSame('In Progress', $issue->fresh()->status);

        $task = MaintenanceTask::firstOrFail();
        $this->actingAs($c)->patch("/maintenance/{$task->id}/complete", [
            'actions_taken' => 'Replaced RAM', 'completed_at' => today()->toDateString(), 'mark_working' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Completed', $task->fresh()->status);
        $this->assertSame('Resolved', $issue->fresh()->status);
        $this->assertSame('Working', $e->fresh()->status);
        $this->actingAs($c)->get("/equipment/{$e->id}?tab=maintenance")->assertSee('Replaced RAM');
    }

    /** TC-10 */
    public function test_due_preventive_schedule_appears_on_dashboard(): void
    {
        $e = Equipment::factory()->create(['property_no' => 'PC-555']);
        PreventiveSchedule::create(['equipment_id' => $e->id, 'task_type' => 'Cleaning', 'frequency_days' => 30, 'next_due' => today()]);

        $this->actingAs($this->custodian())->get('/dashboard')
            ->assertOk()->assertSee('Preventive maintenance reminders')->assertSee('PC-555')->assertSee('Due today');
    }

    public function test_mark_preventive_done_moves_next_due(): void
    {
        $e = Equipment::factory()->create();
        $p = PreventiveSchedule::create(['equipment_id' => $e->id, 'task_type' => 'Cleaning', 'frequency_days' => 30, 'next_due' => today()->subDay()]);

        $this->actingAs($this->custodian())->patch("/preventive/{$p->id}/done", ['notes' => 'Cleaned fans'])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertTrue($p->last_done->isToday());
        $this->assertSame(today()->addDays(30)->toDateString(), $p->next_due->toDateString());

        // The completion is kept in the log (it was one day late).
        $log = $p->logs()->firstOrFail();
        $this->assertSame('Cleaned fans', $log->notes);
        $this->assertFalse($log->wasOnTime());
        $this->actingAs($this->custodian())->get('/preventive?view=log')->assertOk()->assertSee('Cleaned fans');
    }

    /** TC-20: every list can be downloaded as PDF and CSV. */
    public function test_pdf_and_csv_downloads(): void
    {
        $c = $this->custodian();
        Equipment::factory()->create(['property_no' => 'PC-321', 'name' => 'Lenovo ThinkCentre']);
        Equipment::factory()->create(['property_no' => 'PC-999', 'type' => 'Monitor']);

        foreach (['inventory', 'maintenance', 'issues', 'preventive', 'preventive-log', 'lab-usage'] as $type) {
            $pdf = $this->actingAs($c)->get("/exports/{$type}?format=pdf");
            $pdf->assertOk();
            $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
            $this->actingAs($c)->get("/exports/{$type}?format=csv")->assertOk();
        }

        // The CSV follows the filters of the page it was started from.
        $csv = $this->actingAs($c)->get('/exports/inventory?format=csv&type=Computer')->streamedContent();
        $this->assertStringContainsString('PC-321', $csv);
        $this->assertStringContainsString('Lenovo ThinkCentre', $csv);
        $this->assertStringNotContainsString('PC-999', $csv);

        // Only the administrator can download the activity log.
        $this->actingAs($c)->get('/exports/activity?format=csv')->assertForbidden();
        $this->actingAs($this->admin())->get('/exports/activity?format=csv')->assertOk();
    }
}
