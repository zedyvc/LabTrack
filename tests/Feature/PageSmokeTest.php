<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\IssueReport;
use App\Models\LabBooking;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

/** Loads the demo data and opens every page as each role. */
class PageSmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_every_page_renders_for_staff(): void
    {
        $booking = LabBooking::where('status', 'Completed')->first();
        $issue = IssueReport::first();
        $pc = Equipment::where('property_no', 'PC-001')->first();

        foreach (['admin', 'custodian'] as $username) {
            $user = User::where('username', $username)->first();
            $pages = [
                '/dashboard', '/equipment', '/equipment?status=all&q=Dell', "/equipment/{$pc->id}", '/equipment/import',
                '/issues', "/issues/{$issue->id}", '/maintenance', "/maintenance?issue={$issue->id}", '/preventive', '/preventive?filter=due',
                '/bookings', '/bookings?date=all', '/bookings?date=all&status=overstay', '/bookings/create', "/bookings/{$booking->id}", "/bookings/{$booking->id}/edit",
                '/insights', '/insights?days=365', '/notifications', '/class-lists', '/preventive?view=log', '/maintenance?status=overdue',
                '/equipment/labels', "/equipment/{$pc->id}/qr.svg", '/bookings?date=all&status=Requested',
            ];
            if ($username === 'admin') {
                array_push($pages, '/access-control', '/admin/activity', '/admin/recycle-bin', '/admin/settings');
            }
            foreach ($pages as $page) {
                $this->actingAs($user)->get($page)->assertOk();
            }
        }

        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin)->get("/equipment/{$pc->id}")->assertSee('Last used by');
    }

    public function test_reporter_pages(): void
    {
        $reporter = User::where('username', 'student')->first();
        $own = IssueReport::where('reporter_id', $reporter->id)->first();

        foreach (['/dashboard', '/equipment', '/issues', "/issues/{$own->id}", '/bookings', '/notifications'] as $page) {
            $this->actingAs($reporter)->get($page)->assertOk();
        }
        // Read-only schedule: no Time In/Out actions and no student names.
        $this->actingAs($reporter)->get('/bookings?date=all')->assertDontSee('/time-in')->assertDontSee('New Booking');
        $tonight = LabBooking::whereDate('booking_date', today())->first();
        $this->actingAs($reporter)->get("/bookings/{$tonight->id}")->assertOk()->assertSee('visible to the laboratory custodian only');
    }
}
