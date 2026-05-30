<?php

namespace Tests\Feature;

use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TermManagementTest extends TestCase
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

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_only_admin_may_reach_terms_screen(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/terms')->assertOk();
        $this->actingAs($this->user('bursar'))->get('/admin/terms')->assertForbidden();
        $this->actingAs($this->user('principal'))->get('/admin/terms')->assertForbidden();
    }

    public function test_admin_creates_a_term(): void
    {
        Livewire::actingAs($this->user('admin'))->test('admin.terms')
            ->call('openCreate')
            ->set('name', 'Term 1')->set('year', 2026)
            ->set('starts_on', '2026-01-06')->set('ends_on', '2026-04-10')
            ->set('is_current', true)
            ->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('terms', ['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
    }

    public function test_end_date_must_not_precede_start_date(): void
    {
        Livewire::actingAs($this->user('admin'))->test('admin.terms')
            ->call('openCreate')
            ->set('name', 'Term X')->set('year', 2026)
            ->set('starts_on', '2026-04-10')->set('ends_on', '2026-01-06')
            ->call('save')->assertHasErrors('ends_on');
    }

    public function test_term_name_is_unique_within_a_year(): void
    {
        Term::create(['name' => 'Term 1', 'year' => 2026, 'starts_on' => '2026-01-06', 'ends_on' => '2026-04-10']);

        Livewire::actingAs($this->user('admin'))->test('admin.terms')
            ->call('openCreate')
            ->set('name', 'Term 1')->set('year', 2026)
            ->set('starts_on', '2026-01-06')->set('ends_on', '2026-04-10')
            ->call('save')->assertHasErrors('name');

        // Same name in a different year is fine.
        Livewire::actingAs($this->user('admin'))->test('admin.terms')
            ->call('openCreate')
            ->set('name', 'Term 1')->set('year', 2027)
            ->set('starts_on', '2027-01-06')->set('ends_on', '2027-04-10')
            ->call('save')->assertHasNoErrors();
    }

    public function test_only_one_term_is_current_at_the_model_level(): void
    {
        $t1 = Term::create(['name' => 'Term 1', 'year' => 2026, 'starts_on' => '2026-01-06', 'ends_on' => '2026-04-10', 'is_current' => true]);
        $t2 = Term::create(['name' => 'Term 2', 'year' => 2026, 'starts_on' => '2026-05-05', 'ends_on' => '2026-08-10', 'is_current' => true]);

        // Creating t2 as current must have unset t1.
        $this->assertFalse($t1->fresh()->is_current);
        $this->assertTrue($t2->fresh()->is_current);
        $this->assertSame(1, Term::current()->count());
    }

    public function test_make_current_switches_the_current_term(): void
    {
        $admin = $this->user('admin');
        $t1 = Term::create(['name' => 'Term 1', 'year' => 2026, 'starts_on' => '2026-01-06', 'ends_on' => '2026-04-10', 'is_current' => true]);
        $t2 = Term::create(['name' => 'Term 2', 'year' => 2026, 'starts_on' => '2026-05-05', 'ends_on' => '2026-08-10']);

        Livewire::actingAs($admin)->test('admin.terms')->call('makeCurrent', $t2->id);

        $this->assertFalse($t1->fresh()->is_current);
        $this->assertTrue($t2->fresh()->is_current);
        $this->assertSame($t2->id, Term::current()->first()->id);
    }
}
