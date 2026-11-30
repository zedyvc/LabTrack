<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\User;
use Tests\TestCase;

/** Icon row actions, account paging, class-list teacher suggestions, recycle bin tabs. */
class TablesAndListsTest extends TestCase
{
    public function test_row_actions_are_icons_with_labels_and_a_fallback_menu(): void
    {
        $c = $this->custodian();
        $issue = IssueReport::create(['equipment_id' => Equipment::factory()->create()->id, 'reporter_id' => $c->id, 'report_date' => today(), 'description' => 'Loose cable', 'status' => 'Reported']);
        $html = $this->actingAs($c)->get('/issues')->assertOk()->getContent();

        $this->assertStringContainsString('<th class="text-center">Actions</th>', $html);
        $this->assertStringContainsString('aria-label="Edit" data-tip="Edit"', $html);   // icon button with tooltip
        $this->assertStringContainsString('ra-menu', $html);                              // "⋯" menu for narrow screens
        $this->assertStringContainsString('aria-label="Actions for issue #'.$issue->id.'"', $html);
    }

    public function test_accounts_table_can_show_a_chosen_number_per_page(): void
    {
        $admin = $this->admin();
        User::factory()->count(14)->create();

        $this->actingAs($admin)->get('/access-control')->assertOk()->assertSee('Showing 1–10 of 15')->assertSee('Rows per page');
        $this->actingAs($admin)->get('/access-control?per_page=25')->assertOk()->assertSee('Showing 1–15 of 15');
        // Unknown sizes fall back to 10.
        $this->actingAs($admin)->get('/access-control?per_page=7')->assertOk()->assertSee('Showing 1–10 of 15');
    }

    public function test_class_list_offers_teacher_accounts(): void
    {
        $teacher = $this->reporter('teacher');
        $student = $this->reporter('student');

        $this->actingAs($this->custodian())->get('/class-lists/create')->assertOk()
            ->assertSee('<datalist id="teacherAccounts">', false)
            ->assertSee('<option value="'.e($teacher->name).'">Teacher</option>', false)
            ->assertDontSee('<option value="'.e($student->name).'"', false);
    }

    public function test_recycle_bin_uses_tabs(): void
    {
        $c = $this->custodian();
        $issue = IssueReport::create(['equipment_id' => Equipment::factory()->create()->id, 'reporter_id' => $c->id, 'report_date' => today(), 'description' => 'Broken fan', 'status' => 'Reported']);
        $issue->delete();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/recycle-bin')->assertOk()->assertSee('Broken fan')->assertSee('Issue report');
        $this->actingAs($admin)->get('/admin/recycle-bin?tab=issues')->assertOk()->assertSee('Broken fan');
        $this->actingAs($admin)->get('/admin/recycle-bin?tab=bookings')->assertOk()->assertDontSee('Broken fan')->assertSee('The recycle bin is empty');
    }
}
