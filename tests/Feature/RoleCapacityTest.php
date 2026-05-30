<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleCapacityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['admin', 'principal', 'deputy_principal', 'bursar'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        Notification::fake();
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function withRole(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_only_one_principal_is_allowed(): void
    {
        $this->withRole('principal'); // the one allowed principal

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->set('name', 'Second Principal')->set('email', 'p2@example.com')->set('role', 'principal')
            ->call('createUser')
            ->assertHasErrors('role');

        $this->assertSame(0, User::where('email', 'p2@example.com')->count());
        $this->assertSame(1, User::role('principal')->count());
    }

    public function test_two_deputies_allowed_but_not_three(): void
    {
        $this->withRole('deputy_principal');
        $this->withRole('deputy_principal'); // now at the cap of 2

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->set('name', 'Third Deputy')->set('email', 'd3@example.com')->set('role', 'deputy_principal')
            ->call('createUser')
            ->assertHasErrors('role');

        $this->assertSame(2, User::role('deputy_principal')->count());
    }

    public function test_two_bursars_allowed(): void
    {
        $this->withRole('bursar'); // one existing

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->set('name', 'Second Bursar')->set('email', 'b2@example.com')->set('role', 'bursar')
            ->call('createUser')
            ->assertHasNoErrors();

        $this->assertSame(2, User::role('bursar')->count());
    }

    public function test_admin_role_is_unlimited(): void
    {
        $this->admin();
        $this->admin();

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->set('name', 'Another Admin')->set('email', 'a4@example.com')->set('role', 'admin')
            ->call('createUser')
            ->assertHasNoErrors();

        $this->assertTrue(User::where('email', 'a4@example.com')->first()->hasRole('admin'));
    }

    public function test_changing_role_to_a_full_role_is_blocked(): void
    {
        $this->withRole('principal');           // the principal seat is taken
        $bursar = $this->withRole('bursar');     // we'll try to promote this user

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->call('openEdit', $bursar->id)
            ->set('editRole', 'principal')
            ->call('updateRole')
            ->assertHasErrors('editRole');

        $this->assertTrue($bursar->fresh()->hasRole('bursar'));
    }

    public function test_re_saving_a_users_own_existing_role_is_allowed(): void
    {
        // The sole principal; re-saving 'principal' on themselves must not trip the cap.
        $principal = $this->withRole('principal');

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->call('openEdit', $principal->id)
            ->set('editRole', 'principal')
            ->call('updateRole')
            ->assertHasNoErrors();

        $this->assertTrue($principal->fresh()->hasRole('principal'));
    }
}
