<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SidebarNavTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['admin', 'principal', 'deputy_principal', 'bursar'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function user(?string $role): User
    {
        $u = User::factory()->create();
        if ($role) {
            $u->assignRole($role);
        }

        return $u;
    }

    public function test_admin_sidebar_shows_admin_items_only(): void
    {
        $res = $this->actingAs($this->user('admin'))->get('/dashboard');

        $res->assertOk()
            ->assertSee('User Management')   // admin
            ->assertSee('Students')          // bursar|admin
            ->assertSee('Audit Log')         // admin|principal
            ->assertDontSee('Unmatched Payments') // bursar only
            ->assertDontSee('Approvals');    // principal/deputy only
    }

    public function test_bursar_sidebar_shows_bursar_items(): void
    {
        $res = $this->actingAs($this->user('bursar'))->get('/dashboard');

        $res->assertOk()
            ->assertSee('Income')
            ->assertSee('Unmatched Payments')
            ->assertSee('Fee Structure')
            ->assertSee('Staff')
            ->assertDontSee('User Management') // admin only
            ->assertDontSee('Approvals');      // principal/deputy only
    }

    public function test_principal_sidebar_shows_approvals_and_audit_not_admin_tools(): void
    {
        $res = $this->actingAs($this->user('principal'))->get('/dashboard');

        $res->assertOk()
            ->assertSee('Approvals')
            ->assertSee('Audit Log')
            ->assertSee('Reports')
            ->assertDontSee('User Management')
            ->assertDontSee('Unmatched Payments')
            ->assertDontSee('Fee Structure');
    }

    public function test_role_name_renders_under_the_profile(): void
    {
        $this->actingAs($this->user('deputy_principal'))->get('/dashboard')
            ->assertOk()
            ->assertSee('Deputy Principal'); // humanised role label
    }

    public function test_placeholder_routes_are_still_protected_by_middleware(): void
    {
        // A bursar may NOT see the admin-only audit log (hiding the nav item isn't the guard).
        $this->actingAs($this->user('bursar'))->get('/audit-log')->assertForbidden();
        // …but an admin can.
        $this->actingAs($this->user('admin'))->get('/audit-log')->assertOk();
        // Approvals is principal/deputy only.
        $this->actingAs($this->user('bursar'))->get('/approvals')->assertForbidden();
        $this->actingAs($this->user('principal'))->get('/approvals')->assertOk();
    }

    public function test_income_index_is_visible_to_the_three_finance_roles(): void
    {
        $this->actingAs($this->user('principal'))->get('/income')->assertOk();
        $this->actingAs($this->user('bursar'))->get('/income')->assertOk();
        // Admin doesn't touch money.
        $this->actingAs($this->user('admin'))->get('/income')->assertForbidden();
    }
}
