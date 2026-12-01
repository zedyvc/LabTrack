<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\IssueReport;
use Tests\TestCase;

/** The equipment page is split into tabs: Overview, Usage, Maintenance, Issues, Preventive, Change history. */
class EquipmentTabsTest extends TestCase
{
    public function test_overview_shows_details_and_tabs_hold_the_history(): void
    {
        $c = $this->custodian();
        $e = Equipment::factory()->create(['serial_no' => 'SN-TAB-1']);
        IssueReport::create(['equipment_id' => $e->id, 'reporter_id' => $c->id, 'report_date' => today(), 'description' => 'Sticky keys', 'status' => 'Reported']);

        // Overview: details, status bar and tab counts, but not the issue table.
        $this->actingAs($c)->get("/equipment/{$e->id}")->assertOk()
            ->assertSee('SN-TAB-1')->assertSee('Open issues')->assertSee('Maintenance')->assertDontSee('Sticky keys');

        $this->actingAs($c)->get("/equipment/{$e->id}?tab=issues")->assertOk()->assertSee('Sticky keys');
        $this->actingAs($c)->get("/equipment/{$e->id}?tab=usage")->assertOk()->assertSee('No recorded use yet');
        $this->actingAs($c)->get("/equipment/{$e->id}?tab=maintenance")->assertOk()->assertSee('No maintenance recorded');
    }

    public function test_admin_only_tab_falls_back_to_overview_for_others(): void
    {
        $e = Equipment::factory()->create();
        $this->actingAs($this->custodian())->get("/equipment/{$e->id}?tab=changes")->assertOk()
            ->assertDontSee('Who changed this record')->assertSee('Property office');
    }
}
