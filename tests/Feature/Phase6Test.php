<?php

namespace Tests\Feature;

use App\Enums\IncomeSource;
use App\Enums\IncomeStatus;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\FeeCharge;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class Phase6Test extends TestCase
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

    // ---- audit log ----------------------------------------------------------------

    public function test_recording_income_writes_an_audit_entry(): void
    {
        $bursar = $this->user('bursar');
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);

        Livewire::actingAs($bursar)->test('income.record-income')
            ->set('source', 'bank')->set('amount', '5000')->set('term_id', $term->id)
            ->call('record')->assertHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['action' => 'income.recorded', 'user_id' => $bursar->id]);
    }

    public function test_approving_expense_writes_an_audit_entry(): void
    {
        $bursar = $this->user('bursar');
        $principal = $this->user('principal');
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $budget = Budget::create(['term_id' => $term->id, 'category' => 'maintenance', 'amount' => 50000]);
        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'x', 'amount' => 1000, 'created_by' => $bursar->id]);

        Livewire::actingAs($principal)->test('expense.expense-workflow')->call('approve', $expense->id);

        $this->assertDatabaseHas('audit_logs', ['action' => 'expense.approved', 'user_id' => $principal->id, 'auditable_id' => $expense->id]);
    }

    public function test_mpesa_callback_writes_a_system_audit_entry_with_no_user(): void
    {
        Student::create(['admission_number' => 'ADM001', 'name' => 'Asha']);

        $this->postJson('/api/payments/confirmation', [
            'TransID' => 'AUD123', 'TransAmount' => '5000', 'BillRefNumber' => 'ADM001', 'MSISDN' => '254700',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'income.mpesa_received', 'user_id' => null]);
    }

    public function test_audit_log_screen_is_admin_or_principal_only(): void
    {
        $this->actingAs($this->user('admin'))->get('/audit-log')->assertOk();
        $this->actingAs($this->user('principal'))->get('/audit-log')->assertOk();
        $this->actingAs($this->user('bursar'))->get('/audit-log')->assertForbidden();
        $this->actingAs($this->user('deputy_principal'))->get('/audit-log')->assertForbidden();
    }

    // ---- dashboard ----------------------------------------------------------------

    public function test_dashboard_is_role_aware(): void
    {
        Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);

        // Finance role sees money widgets.
        $this->actingAs($this->user('bursar'))->get('/dashboard')
            ->assertOk()->assertSee('Fee collection rate')->assertSee('Budget status');

        // Admin sees user stats, NOT money.
        $this->actingAs($this->user('admin'))->get('/dashboard')
            ->assertOk()->assertSee('Total users')->assertDontSee('Fee collection rate');
    }

    // ---- reports ------------------------------------------------------------------

    public function test_reports_page_renders_for_finance_roles_and_blocks_admin(): void
    {
        $this->actingAs($this->user('principal'))->get('/reports')
            ->assertOk()->assertSee('Income statement by source')->assertSee('Expense report by category');

        $this->actingAs($this->user('admin'))->get('/reports')->assertForbidden();
    }

    public function test_per_student_statement_computes_running_balance(): void
    {
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        $student = Student::create(['admission_number' => 'ADM050', 'name' => 'Test Learner', 'form' => 'Form 2']);
        FeeCharge::create(['student_id' => $student->id, 'term_id' => $term->id, 'description' => 'Tuition', 'amount' => 30000]);
        Income::create(['student_id' => $student->id, 'term_id' => $term->id, 'source' => IncomeSource::Mpesa, 'amount' => 18000, 'status' => IncomeStatus::Matched]);

        Livewire::actingAs($this->user('bursar'))->test('reports.reports')
            ->set('term_id', $term->id)
            ->set('admission_number', 'ADM050')
            ->assertSee('Test Learner')
            ->assertSee('12,000.00'); // 30,000 charged − 18,000 paid
    }

    public function test_income_by_source_totals_are_grouped(): void
    {
        $term = Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
        Income::create(['term_id' => $term->id, 'source' => IncomeSource::Government, 'amount' => 100000, 'status' => IncomeStatus::Matched]);
        Income::create(['term_id' => $term->id, 'source' => IncomeSource::Bank, 'amount' => 25000, 'status' => IncomeStatus::Matched]);

        Livewire::actingAs($this->user('principal'))->test('reports.reports')
            ->set('term_id', $term->id)
            ->assertSee('government')
            ->assertSee('100,000.00');
    }
}
