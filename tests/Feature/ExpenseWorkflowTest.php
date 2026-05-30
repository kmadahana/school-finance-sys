<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Staff;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ExpenseWorkflowTest extends TestCase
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

    private function budget(float $amount = 100000): Budget
    {
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);

        // Approved so it's spendable (budgets need approval before use).
        return Budget::create(['term_id' => $term->id, 'category' => 'maintenance', 'amount' => $amount, 'status' => 'approved']);
    }

    // ---- budgets ------------------------------------------------------------------

    public function test_bursar_allocates_a_budget(): void
    {
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);

        Livewire::actingAs($this->user('bursar'))
            ->test('budget.manage-budgets')
            ->call('openCreate')
            ->set('category', 'salaries')
            ->set('amount', '500000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('budgets', ['term_id' => $term->id, 'category' => 'salaries', 'amount' => 500000]);
    }

    public function test_budget_category_is_unique_per_term(): void
    {
        $budget = $this->budget();

        Livewire::actingAs($this->user('bursar'))
            ->test('budget.manage-budgets')
            ->set('term_id', $budget->term_id)
            ->call('openCreate')
            ->set('category', 'maintenance') // already exists for this term
            ->set('amount', '1000')
            ->call('save')
            ->assertHasErrors('category');
    }

    public function test_principal_can_view_but_not_allocate_budgets(): void
    {
        // Viewing is allowed.
        Livewire::actingAs($this->user('principal'))->test('budget.manage-budgets')->assertOk();

        // The backend manage-guard blocks the action even if called directly.
        Livewire::actingAs($this->user('principal'))
            ->test('budget.manage-budgets')
            ->call('openCreate')
            ->assertForbidden();
    }

    // ---- expense workflow ---------------------------------------------------------

    public function test_bursar_creates_then_principal_approves_then_bursar_pays(): void
    {
        $budget = $this->budget();
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $staff = Staff::create(['name' => 'John', 'category' => 'bom_teacher']);

        // 1) Bursar requests.
        Livewire::actingAs($bursar)
            ->test('expense.expense-workflow')
            ->call('openCreate')
            ->set('budget_id', $budget->id)
            ->set('payee_type', 'staff')
            ->set('staff_id', $staff->id)
            ->set('amount', '15000')
            ->set('description', 'Roof repair')
            ->call('createExpense')
            ->assertHasNoErrors();

        $expense = Expense::first();
        $this->assertSame(ExpenseStatus::Pending, $expense->status);

        // 2) Principal approves.
        Livewire::actingAs($principal)->test('expense.expense-workflow')->call('approve', $expense->id);
        $expense->refresh();
        $this->assertSame(ExpenseStatus::Approved, $expense->status);
        $this->assertSame($principal->id, $expense->approved_by);

        // 3) Bursar pays (simulated).
        Livewire::actingAs($bursar)->test('expense.expense-workflow')->call('markPaid', $expense->id);
        $expense->refresh();
        $this->assertSame(ExpenseStatus::Paid, $expense->status);
        $this->assertStringStartsWith('SIM-', $expense->paid_reference);
    }

    public function test_creator_cannot_approve_their_own_expense_even_with_approver_role(): void
    {
        $budget = $this->budget();
        // A user who is BOTH bursar and principal.
        $dual = $this->user('bursar');
        $dual->assignRole('principal');

        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'x', 'amount' => 1000, 'created_by' => $dual->id]);

        Livewire::actingAs($dual)->test('expense.expense-workflow')->call('approve', $expense->id);

        // Separation of duties: still pending, flashed an error.
        $this->assertSame(ExpenseStatus::Pending, $expense->fresh()->status);
    }

    public function test_bursar_cannot_approve(): void
    {
        $budget = $this->budget();
        $bursar = $this->user('bursar');
        $other = $this->user('bursar');
        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'x', 'amount' => 1000, 'created_by' => $other->id]);

        // approve() is guarded to principal/deputy — a bursar calling it is forbidden.
        Livewire::actingAs($bursar)->test('expense.expense-workflow')->call('approve', $expense->id)->assertForbidden();
        $this->assertSame(ExpenseStatus::Pending, $expense->fresh()->status);
    }

    public function test_cannot_pay_an_unapproved_expense(): void
    {
        $budget = $this->budget();
        $bursar = $this->user('bursar');
        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'x', 'amount' => 1000, 'created_by' => $bursar->id]);

        Livewire::actingAs($bursar)->test('expense.expense-workflow')->call('markPaid', $expense->id);

        $this->assertSame(ExpenseStatus::Pending, $expense->fresh()->status); // unchanged
    }

    public function test_budget_spent_reflects_committed_expenses(): void
    {
        $budget = $this->budget(100000);
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');

        $e1 = Expense::create(['budget_id' => $budget->id, 'description' => 'a', 'amount' => 30000, 'created_by' => $bursar->id]);
        $e1->approve($principal);
        Expense::create(['budget_id' => $budget->id, 'description' => 'b', 'amount' => 50000, 'created_by' => $bursar->id]); // pending

        $budget->refresh();
        $this->assertSame('30000.00', $budget->spent);     // only the approved one
        $this->assertSame('70000.00', $budget->remaining);
    }
}
