<?php

namespace Tests\Feature;

use App\Support\Dashboard;
use Tests\TestCase;

/** Customizable dashboard: per-user, server-side widget visibility and order. */
class DashboardPrefsTest extends TestCase
{
    public function test_role_defaults(): void
    {
        $staff = Dashboard::layout($this->custodian());
        $this->assertSame('kpis', $staff['order'][0]);
        $this->assertSame([], $staff['hidden']);
        $this->assertNotContains('report_cta', $staff['order']);

        $teacher = Dashboard::layout($this->reporter('teacher'));
        $this->assertSame('my_bookings', $teacher['order'][0]);
        $this->assertContains('kpis', $teacher['hidden']);

        $student = Dashboard::layout($this->reporter('student'));
        $visible = array_values(array_diff($student['order'], $student['hidden']));
        $this->assertSame(['report_cta', 'recent_issues'], $visible);
        $this->assertNotContains('attention', $student['order']);
    }

    public function test_user_can_save_hidden_widgets_and_order(): void
    {
        $user = $this->custodian();
        $order = ['schedule', 'kpis', 'usage_chart', 'equipment_health', 'attention', 'recent_issues'];

        $this->actingAs($user)->patchJson('/account/dashboard-prefs', ['order' => $order, 'hidden' => ['usage_chart']])
            ->assertOk()->assertJsonPath('layout.hidden', ['usage_chart']);

        $this->assertSame(['order' => $order, 'hidden' => ['usage_chart']], $user->fresh()->dashboard_prefs);
        $layout = Dashboard::layout($user->fresh());
        $this->assertSame($order, $layout['order']);

        // Hidden widgets are rendered hidden on the server, so they never flash.
        $html = $this->actingAs($user->fresh())->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-widget="usage_chart"[^>]*\shidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-widget="schedule"[^>]*\shidden/', $html);
        $this->assertLessThan(strpos($html, 'data-widget="usage_chart"'), strpos($html, 'data-widget="schedule"'));
    }

    public function test_reset_returns_to_the_role_default(): void
    {
        $user = $this->custodian();
        $user->forceFill(['dashboard_prefs' => ['order' => ['recent_issues'], 'hidden' => ['kpis']]])->save();

        $this->actingAs($user)->patchJson('/account/dashboard-prefs', ['reset' => true])->assertOk();

        $this->assertNull($user->fresh()->dashboard_prefs);
        $this->assertSame(Dashboard::defaults($user), Dashboard::layout($user->fresh()));
    }

    public function test_unknown_or_forbidden_widget_keys_are_rejected(): void
    {
        $student = $this->reporter('student');

        $this->actingAs($student)->patchJson('/account/dashboard-prefs', ['order' => ['report_cta', 'hacker_widget'], 'hidden' => []])
            ->assertStatus(422)->assertJsonValidationErrors('order.1');
        // "Needs attention" is a staff widget; a student cannot add it.
        $this->actingAs($student)->patchJson('/account/dashboard-prefs', ['order' => ['attention'], 'hidden' => []])
            ->assertStatus(422);
        $this->actingAs($student)->patchJson('/account/dashboard-prefs', ['order' => ['kpis', 'kpis'], 'hidden' => []])
            ->assertStatus(422);

        $this->assertNull($student->fresh()->dashboard_prefs);
    }

    public function test_preferences_belong_to_one_user_only(): void
    {
        $a = $this->custodian();
        $b = $this->custodian();

        $this->actingAs($a)->patchJson('/account/dashboard-prefs', [
            'order' => Dashboard::defaults($a)['order'], 'hidden' => ['schedule', 'attention'],
        ])->assertOk();

        $this->assertSame(['schedule', 'attention'], Dashboard::layout($a->fresh())['hidden']);
        $this->assertNull($b->fresh()->dashboard_prefs);
        $this->assertSame([], Dashboard::layout($b->fresh())['hidden']);
    }

    public function test_guests_cannot_save_preferences(): void
    {
        $this->patchJson('/account/dashboard-prefs', ['order' => ['kpis'], 'hidden' => []])->assertUnauthorized();
    }

    public function test_dashboard_renders_for_every_role(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertOk()->assertSee('Customize dashboard')->assertSee('Needs attention');
        $this->actingAs($this->reporter('teacher'))->get('/dashboard')->assertOk()->assertSee('My bookings');
        $this->actingAs($this->reporter('student'))->get('/dashboard')->assertOk()->assertSee('Report an issue')->assertDontSee('Needs attention');
    }
}
