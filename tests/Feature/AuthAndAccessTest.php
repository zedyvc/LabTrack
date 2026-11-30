<?php

namespace Tests\Feature;

use App\Models\RolePermission;
use App\Models\User;
use App\Support\Permissions;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    /** TC-01 */
    public function test_valid_login_redirects_to_dashboard(): void
    {
        $user = User::factory()->custodian()->create(['username' => 'jose', 'password' => 'secret123']);

        $this->post('/login', ['login' => 'jose', 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_login_with_email_also_works(): void
    {
        User::factory()->create(['email' => 'ana@student.edu', 'password' => 'secret123']);

        $this->post('/login', ['login' => 'ana@student.edu', 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    /** TC-02 */
    public function test_wrong_password_shows_error(): void
    {
        User::factory()->create(['username' => 'jose', 'password' => 'secret123']);

        $this->from('/login')->post('/login', ['login' => 'jose', 'password' => 'nope'])
            ->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    /** TC-03 */
    public function test_deactivated_account_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['username' => 'mark', 'password' => 'secret123']);

        $this->post('/login', ['login' => 'mark', 'password' => 'secret123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_logged_out(): void
    {
        $user = $this->custodian();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->update(['is_active' => false]);
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/equipment')->assertRedirect('/login');
    }

    /** TC-04 */
    public function test_reporter_cannot_open_access_control(): void
    {
        $this->actingAs($this->reporter())->get('/access-control')->assertForbidden();
        $this->actingAs($this->custodian())->get('/access-control')->assertForbidden();
        $this->actingAs($this->admin())->get('/access-control')->assertOk();
    }

    public function test_reporter_cannot_open_maintenance_insights_or_downloads(): void
    {
        $reporter = $this->reporter();
        $this->actingAs($reporter)->get('/maintenance')->assertForbidden();
        $this->actingAs($reporter)->get('/insights')->assertForbidden();
        $this->actingAs($reporter)->get('/exports/inventory?format=csv')->assertForbidden();
        $this->actingAs($reporter)->get('/equipment')->assertOk()->assertDontSee('Download');
    }

    public function test_admin_can_create_and_deactivate_accounts(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/access-control/users', [
            'name' => 'New Teacher', 'username' => 'newteacher', 'email' => 'nt@school.edu',
            'role' => 'reporter', 'reporter_type' => 'teacher', 'is_active' => '1', 'password' => 'password123',
        ])->assertSessionHasNoErrors();

        $user = User::where('username', 'newteacher')->firstOrFail();
        $this->assertSame('teacher', $user->reporter_type);

        $this->actingAs($admin)->patch("/access-control/users/{$user->id}/toggle");
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->patch("/access-control/users/{$admin->id}/toggle");
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_permission_matrix_changes_access(): void
    {
        $admin = $this->admin();
        $reporter = $this->reporter();

        // Give reporters view access to reports.
        $perm = [];
        foreach (Permissions::defaults()['reporter'] as $module => $v) {
            foreach (['view', 'create', 'edit', 'delete'] as $i => $a) {
                if ($v[$i]) {
                    $perm['reporter'][$module][$a] = 1;
                }
            }
        }
        $perm['reporter']['reports']['view'] = 1;
        foreach (Permissions::defaults()['custodian'] as $module => $v) {
            foreach (['view', 'create', 'edit', 'delete'] as $i => $a) {
                if ($v[$i]) {
                    $perm['custodian'][$module][$a] = 1;
                }
            }
        }

        $this->actingAs($admin)->put('/access-control/permissions', ['perm' => $perm])->assertSessionHasNoErrors();
        $this->assertTrue(RolePermission::where(['role' => 'reporter', 'module' => 'reports'])->first()->can_view);
        $this->actingAs($reporter->fresh())->get('/insights')->assertOk();
        $this->actingAs($reporter->fresh())->get('/exports/inventory?format=csv')->assertOk();
    }

    public function test_user_can_update_own_account(): void
    {
        $user = $this->reporter();

        $this->actingAs($user)->put('/account', [
            'name' => 'Updated Name', 'email' => 'updated@student.edu',
            'current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->post('/logout');
        $this->post('/login', ['login' => $user->username, 'password' => 'newpassword1'])->assertRedirect('/dashboard');
    }
}
