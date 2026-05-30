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

class PayrollTest extends TestCase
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

    private function salariesBudget(): Budget
    {
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);

        return Budget::create(['term_id' => $term->id, 'category' => 'salaries', 'amount' => 1000000, 'status' => 'approved']);
    }

    public function test_staff_screen_is_admin_or_bursar_and_blocks_others(): void
    {
        $this->actingAs($this->user('admin'))->get('/staff')->assertOk();
        $this->actingAs($this->user('bursar'))->get('/staff')->assertOk();
        $this->actingAs($this->user('principal'))->get('/staff')->assertForbidden();
    }

    public function test_payroll_screen_is_bursar_only(): void
    {
        $this->actingAs($this->user('bursar'))->get('/payroll')->assertOk();
        $this->actingAs($this->user('admin'))->get('/payroll')->assertForbidden();
        $this->actingAs($this->user('principal'))->get('/payroll')->assertForbidden();
    }

    public function test_payroll_pays_salaried_staff_and_allowance_only_tsc_teachers(): void
    {
        $bursar = $this->user('bursar');
        $budget = $this->salariesBudget();

        $cook = Staff::create(['name' => 'Cook A', 'category' => 'cook', 'base_salary' => 20000, 'allowance' => 0, 'is_active' => true]);
        $tsc = Staff::create(['name' => 'TSC A', 'category' => 'tsc_teacher', 'base_salary' => 0, 'extra_duty' => 'Boarding Master', 'allowance' => 8000, 'is_active' => true]);
        $inactive = Staff::create(['name' => 'Gone', 'category' => 'cook', 'base_salary' => 20000, 'is_active' => false]);
        $zero = Staff::create(['name' => 'NoPay', 'category' => 'other', 'base_salary' => 0, 'allowance' => 0, 'is_active' => true]);

        Livewire::actingAs($bursar)->test('payroll.index')
            ->set('budget_id', $budget->id)->set('period', 'May 2026')
            ->call('generatePayroll')->assertHasNoErrors();

        // Two requests created — the salaried cook and the allowance-only TSC teacher.
        $this->assertSame(2, Expense::count());
        $this->assertSame('20000.00', Expense::where('staff_id', $cook->id)->value('amount'));
        $this->assertSame('8000.00', Expense::where('staff_id', $tsc->id)->value('amount')); // allowance only
        $this->assertSame(0, Expense::where('staff_id', $inactive->id)->count());
        $this->assertSame(0, Expense::where('staff_id', $zero->id)->count());

        // All pending, tagged with the period, drawn from the salaries budget.
        $expense = Expense::where('staff_id', $tsc->id)->first();
        $this->assertSame(ExpenseStatus::Pending, $expense->status);
        $this->assertSame('May 2026', $expense->payroll_period);
        $this->assertSame($budget->id, $expense->budget_id);
    }

    public function test_payroll_is_idempotent_per_period(): void
    {
        $bursar = $this->user('bursar');
        $budget = $this->salariesBudget();
        Staff::create(['name' => 'Cook A', 'category' => 'cook', 'base_salary' => 20000, 'is_active' => true]);

        $run = fn () => Livewire::actingAs($bursar)->test('payroll.index')
            ->set('budget_id', $budget->id)->set('period', 'May 2026')->call('generatePayroll');

        $run();
        $run();
        $this->assertSame(1, Expense::count()); // not duplicated

        // A different period creates a fresh request.
        Livewire::actingAs($bursar)->test('payroll.index')
            ->set('budget_id', $budget->id)->set('period', 'June 2026')->call('generatePayroll');
        $this->assertSame(2, Expense::count());
    }

    public function test_payroll_expense_flows_through_approval_and_payment(): void
    {
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $budget = $this->salariesBudget();
        Staff::create(['name' => 'Cook A', 'category' => 'cook', 'base_salary' => 20000, 'is_active' => true]);

        Livewire::actingAs($bursar)->test('payroll.index')
            ->set('budget_id', $budget->id)->set('period', 'May 2026')->call('generatePayroll');

        $expense = Expense::first();
        $expense->approve($principal);
        $expense->markPaid('SIM-PAYROLL-1');

        $this->assertSame(ExpenseStatus::Paid, $expense->fresh()->status);
        $budget->refresh();
        $this->assertSame('20000.00', $budget->spent); // committed against the salaries budget
    }
}
