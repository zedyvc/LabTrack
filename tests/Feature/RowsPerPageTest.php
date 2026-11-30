<?php

namespace Tests\Feature;

use App\Models\Equipment;
use Tests\TestCase;

/** Every table has a "Rows per page" choice (10, 25, 50, 100) that survives searching and filtering. */
class RowsPerPageTest extends TestCase
{
    public function test_every_table_offers_rows_per_page(): void
    {
        $admin = $this->admin();
        foreach (['/equipment', '/issues', '/maintenance', '/preventive', '/preventive?view=log', '/bookings?date=all',
                  '/class-lists', '/access-control', '/admin/activity', '/notifications'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('Rows per page');
        }
    }

    public function test_chosen_size_is_used_and_kept_by_the_filters(): void
    {
        Equipment::factory()->count(30)->create();
        $c = $this->custodian();

        $this->actingAs($c)->get('/equipment')->assertSee('Showing 1–10 of 30');
        $html = $this->actingAs($c)->get('/equipment?per_page=25&q=')->assertSee('Showing 1–25 of 30')->getContent();
        // The search/filter form carries the choice along.
        $this->assertStringContainsString('<input type="hidden" name="per_page" value="25">', $html);
        // Unknown sizes fall back to 10.
        $this->actingAs($c)->get('/equipment?per_page=3')->assertSee('Showing 1–10 of 30');
    }
}
