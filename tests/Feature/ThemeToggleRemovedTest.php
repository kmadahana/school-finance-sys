<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ThemeToggleRemovedTest extends TestCase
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

    public function test_sidebar_has_no_dark_mode_toggle(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Dark mode');
    }

    public function test_settings_still_offers_the_appearance_switch(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings')
            ->assertOk()
            ->assertSee('Appearance')
            ->assertSee('Update password');
    }
}
