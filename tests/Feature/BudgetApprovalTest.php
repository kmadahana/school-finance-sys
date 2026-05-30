<?php

namespace Tests\Feature;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BudgetApprovalTest extends TestCase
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

    private function term(): Term
    {
        return Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
    }

    public function test_a_newly_allocated_budget_is_pending(): void
    {
        $bursar = $this->user('bursar');
        $term = $this->term();

        Livewire::actingAs($bursar)->test('budget.manage-budgets')
            ->set('term_id', $term->id)
            ->call('openCreate')->set('category', 'maintenance')->set('amount', '100000')
            ->call('save')->assertHasNoErrors();

        $budget = Budget::first();
        $this->assertSame(BudgetStatus::Pending, $budget->status);
        $this->assertSame($bursar->id, $budget->created_by);
    }

    public function test_principal_approves_and_bursar_cannot(): void
    {
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $budget = Budget::create(['term_id' => $this->term()->id, 'category' => 'maintenance', 'amount' => 100000]);

        // Bursar may NOT approve.
        Livewire::actingAs($bursar)->test('budget.manage-budgets')->call('approve', $budget->id)->assertForbidden();
        $this->assertSame(BudgetStatus::Pending, $budget->fresh()->status);

        // Principal can.
        Livewire::actingAs($principal)->test('budget.manage-budgets')->call('approve', $budget->id);
        $this->assertSame(BudgetStatus::Approved, $budget->fresh()->status);
        $this->assertSame($principal->id, $budget->fresh()->approved_by);
    }

    public function test_editing_an_approved_budget_returns_it_to_pending(): void
    {
        $bursar = $this->user('bursar');
        $budget = Budget::create(['term_id' => $this->term()->id, 'category' => 'maintenance', 'amount' => 100000, 'status' => 'approved']);

        Livewire::actingAs($bursar)->test('budget.manage-budgets')
            ->call('openEdit', $budget->id)->set('amount', '150000')->call('save')->assertHasNoErrors();

        $this->assertSame(BudgetStatus::Pending, $budget->fresh()->status);
        $this->assertSame('150000.00', $budget->fresh()->amount);
    }

    public function test_expense_cannot_be_raised_against_a_pending_budget(): void
    {
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $budget = Budget::create(['term_id' => $this->term()->id, 'category' => 'maintenance', 'amount' => 100000]); // pending

        $form = fn () => Livewire::actingAs($bursar)->test('expense.expense-workflow')
            ->set('budget_id', $budget->id)->set('payee_type', 'vendor')->set('payee_name', 'Acme')
            ->set('amount', '5000')->set('description', 'Supplies');

        $form()->call('createExpense')->assertHasErrors('budget_id');

        $budget->approve($principal);
        $form()->call('createExpense')->assertHasNoErrors();
    }

    public function test_payroll_rejects_a_pending_budget(): void
    {
        $bursar = $this->user('bursar');
        $budget = Budget::create(['term_id' => $this->term()->id, 'category' => 'salaries', 'amount' => 500000]); // pending

        Livewire::actingAs($bursar)->test('payroll.index')
            ->set('budget_id', $budget->id)->set('period', 'May 2026')
            ->call('generatePayroll')->assertHasErrors('budget_id');
    }
}
