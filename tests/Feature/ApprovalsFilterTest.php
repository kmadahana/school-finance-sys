<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Expense;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ApprovalsFilterTest extends TestCase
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

    public function test_pending_expenses_can_be_filtered_by_category(): void
    {
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $salaries = Budget::create(['term_id' => $term->id, 'category' => 'salaries', 'amount' => 500000, 'status' => 'approved']);
        $maint = Budget::create(['term_id' => $term->id, 'category' => 'maintenance', 'amount' => 100000, 'status' => 'approved']);

        Expense::create(['budget_id' => $salaries->id, 'description' => 'Cook salary', 'amount' => 20000, 'created_by' => $bursar->id]);
        Expense::create(['budget_id' => $maint->id, 'description' => 'Roof repair', 'amount' => 15000, 'created_by' => $bursar->id]);

        // Unfiltered: both categories visible.
        Livewire::actingAs($principal)->test('approvals.index')
            ->assertSee('Cook salary')->assertSee('Roof repair')
            ->assertSee('salaries')->assertSee('maintenance');

        // Filter to salaries only.
        Livewire::actingAs($principal)->test('approvals.index')
            ->set('categoryFilter', 'salaries')
            ->assertSee('Cook salary')
            ->assertDontSee('Roof repair');
    }
}
