<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\MaintenanceTask;
use Tests\TestCase;

class IssueEditAndDisabledActionsTest extends TestCase
{
    private function issue(array $o = []): IssueReport
    {
        $c = $this->custodian();

        return IssueReport::create($o + ['equipment_id' => Equipment::factory()->create()->id, 'reporter_id' => $c->id,
            'report_date' => today(), 'description' => 'Fan is noisy', 'status' => 'Reported', 'priority' => 'Normal']);
    }

    public function test_staff_can_edit_an_issue_report(): void
    {
        $issue = $this->issue();
        $other = Equipment::factory()->create();

        $this->actingAs($this->custodian())->put("/issues/{$issue->id}", [
            'equipment_id' => $other->id, 'reporter_id' => $issue->reporter_id, 'report_date' => today()->toDateString(),
            'description' => 'Fan is noisy and the case is hot', 'priority' => 'High', 'status' => 'In Progress',
        ])->assertSessionHasNoErrors();

        $issue->refresh();
        $this->assertSame($other->id, $issue->equipment_id);
        $this->assertSame('High', $issue->priority);
        $this->assertSame('In Progress', $issue->status);
    }

    public function test_reporters_cannot_edit(): void
    {
        $issue = $this->issue();
        $this->actingAs($this->reporter())->put("/issues/{$issue->id}", ['description' => 'x'])->assertForbidden();
    }

    public function test_cannot_resolve_by_editing_while_a_task_is_open(): void
    {
        $issue = $this->issue(['status' => 'In Progress']);
        MaintenanceTask::create(['equipment_id' => $issue->equipment_id, 'issue_report_id' => $issue->id, 'task' => 'Fix', 'status' => 'Pending']);

        $this->actingAs($this->custodian())->put("/issues/{$issue->id}", [
            'equipment_id' => $issue->equipment_id, 'reporter_id' => $issue->reporter_id, 'report_date' => today()->toDateString(),
            'description' => 'Fan', 'priority' => 'Normal', 'status' => 'Resolved',
        ])->assertSessionHas('error');
        $this->assertSame('In Progress', $issue->fresh()->status);
    }

    public function test_unavailable_actions_are_greyed_out_not_hidden(): void
    {
        $this->issue(['status' => 'Resolved', 'description' => 'Old problem']);
        $html = $this->actingAs($this->custodian())->get('/issues')->assertOk()->getContent();

        $this->assertStringNotContainsString('bi-eye', $html);                                   // no "view" icon any more
        $this->assertStringContainsString('class="ra-disabled"', $html);                         // greyed-out slot
        $this->assertStringContainsString('Mark in progress – This issue is already resolved', $html);
        $this->assertStringContainsString('<button type="button" class="btn btn-icon" disabled', $html);
    }
}
