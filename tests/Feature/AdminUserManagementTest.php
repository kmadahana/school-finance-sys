<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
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

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/users')->assertRedirect(route('login'));
    }

    public function test_non_admin_roles_are_forbidden(): void
    {
        $bursar = User::factory()->create();
        $bursar->assignRole('bursar');
        $this->actingAs($bursar)->get('/admin/users')->assertForbidden();

        $noRole = User::factory()->create();
        $this->actingAs($noRole)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_view_the_page(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')->assertOk()->assertSee('User management');
    }

    public function test_component_mount_blocks_non_admin_at_the_backend(): void
    {
        $bursar = User::factory()->create();
        $bursar->assignRole('bursar');

        Livewire::actingAs($bursar)->test('admin.users')->assertForbidden();
    }

    public function test_admin_creates_user_with_role_and_sends_invite_without_setting_password(): void
    {
        Notification::fake();

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->set('name', 'Penina Bursar')
            ->set('email', 'penina@example.com')
            ->set('role', 'bursar')
            ->call('createUser')
            ->assertHasNoErrors()
            ->assertSet('showCreate', false);

        $user = User::where('email', 'penina@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('bursar'));
        $this->assertTrue($user->is_active);
        // Admin never typed a password — a setup link is sent instead.
        $this->assertFalse(Hash::check('password', $user->password));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_create_user_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dupe@example.com']);

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->set('name', 'Dupe')->set('email', 'dupe@example.com')->set('role', 'bursar')
            ->call('createUser')
            ->assertHasErrors('email');
    }

    public function test_admin_can_change_a_users_role(): void
    {
        $target = User::factory()->create();
        $target->assignRole('bursar');

        Livewire::actingAs($this->admin())
            ->test('admin.users')
            ->call('openEdit', $target->id)
            ->assertSet('editRole', 'bursar')
            ->set('editRole', 'principal')
            ->call('updateRole')
            ->assertHasNoErrors();

        $this->assertTrue($target->fresh()->hasRole('principal'));
        $this->assertFalse($target->fresh()->hasRole('bursar'));
    }

    public function test_admin_cannot_strip_their_own_admin_role(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test('admin.users')
            ->call('openEdit', $admin->id)
            ->set('editRole', 'bursar')
            ->call('updateRole')
            ->assertHasErrors('editRole');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_admin_can_deactivate_another_user_but_not_self(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();

        $c = Livewire::actingAs($admin)->test('admin.users');

        $c->call('toggleActive', $target->id);
        $this->assertFalse($target->fresh()->is_active);

        $c->call('toggleActive', $admin->id);
        $this->assertTrue($admin->fresh()->is_active); // self-deactivation blocked
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        Livewire::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertFalse(auth()->check());
    }
}
