<?php

namespace Tests\Feature;

use App\Support\Dashboard;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    public function test_menu_groups_start_closed_except_the_current_one(): void
    {
        $html = $this->actingAs($this->custodian())->get('/equipment')->assertOk()->getContent();

        // Every folding group renders a toggle button.
        $this->assertGreaterThan(1, substr_count($html, 'data-nav-group='));
        // Only the group holding the current page (Equipment) is open.
        $this->assertSame(1, substr_count($html, 'lt-nav-group is-open'));
        $this->assertMatchesRegularExpression('/lt-nav-group is-open"[^>]*>\s*<button[^>]*aria-expanded="true"/', $html);
    }

    public function test_dashboard_has_all_groups_closed(): void
    {
        $html = $this->actingAs($this->custodian())->get('/dashboard')->assertOk()->getContent();
        $this->assertSame(0, substr_count($html, 'lt-nav-group is-open'));
    }

    public function test_equipment_health_is_in_the_main_column(): void
    {
        $zones = Dashboard::zones(Dashboard::layout($this->custodian()));
        $this->assertContains('equipment_health', $zones['main']);
        $this->assertNotContains('equipment_health', $zones['side']);
    }
}
