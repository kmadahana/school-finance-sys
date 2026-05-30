<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Enums\IncomeSource;
use App\Enums\IncomeStatus;
use App\Exceptions\SeparationOfDutiesException;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\FeeCharge;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class FinanceFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function term(): Term
    {
        return Term::create(['name' => 'Term 1', 'year' => 2026, 'is_current' => true]);
    }

    public function test_fee_balance_is_computed_from_the_ledger(): void
    {
        $term = $this->term();
        $student = Student::create(['admission_number' => 'ADM001', 'name' => 'Asha']);

        FeeCharge::create(['student_id' => $student->id, 'term_id' => $term->id, 'description' => 'Tuition', 'amount' => 30000]);
        FeeCharge::create(['student_id' => $student->id, 'term_id' => $term->id, 'description' => 'Boarding', 'amount' => 20000]);
        // Two payments toward the balance.
        Income::create(['student_id' => $student->id, 'term_id' => $term->id, 'source' => IncomeSource::Mpesa, 'amount' => 15000, 'status' => IncomeStatus::Matched]);
        Income::create(['student_id' => $student->id, 'term_id' => $term->id, 'source' => IncomeSource::Bank, 'amount' => 5000, 'status' => IncomeStatus::Matched]);

        // 50,000 charged − 20,000 paid = 30,000.
        $this->assertSame('30000.00', $student->fresh()->fee_balance);
    }

    public function test_unmatched_income_does_not_count_toward_any_student_balance(): void
    {
        $term = $this->term();
        $student = Student::create(['admission_number' => 'ADM002', 'name' => 'Brian']);
        FeeCharge::create(['student_id' => $student->id, 'term_id' => $term->id, 'description' => 'Tuition', 'amount' => 10000]);

        // Money arrived but the typed admission number matched nobody → unmatched, no student_id.
        Income::create([
            'source' => IncomeSource::Mpesa, 'amount' => 8000, 'status' => IncomeStatus::Unmatched,
            'reference' => 'QWE123', 'typed_admission_number' => 'ADM999',
        ]);

        $this->assertSame('10000.00', $student->fresh()->fee_balance); // unaffected
        $this->assertSame(1, Income::unmatched()->count());
        $this->assertSame(0, Income::matched()->count());
    }

    public function test_budget_spent_and_remaining_count_only_committed_expenses(): void
    {
        $term = $this->term();
        $bursar = User::factory()->create();
        $approver = User::factory()->create();
        $budget = Budget::create(['term_id' => $term->id, 'category' => 'maintenance', 'amount' => 100000]);

        // pending — NOT yet committed
        Expense::create(['budget_id' => $budget->id, 'description' => 'Quote', 'amount' => 40000, 'created_by' => $bursar->id]);
        // approved — committed
        $approved = Expense::create(['budget_id' => $budget->id, 'description' => 'Roof', 'amount' => 25000, 'created_by' => $bursar->id]);
        $approved->approve($approver);
        // paid — committed
        $paid = Expense::create(['budget_id' => $budget->id, 'description' => 'Paint', 'amount' => 10000, 'created_by' => $bursar->id]);
        $paid->approve($approver);
        $paid->markPaid('SIM-123');

        $budget->refresh();
        $this->assertSame('35000.00', $budget->spent);      // 25k + 10k (pending 40k excluded)
        $this->assertSame('65000.00', $budget->remaining);  // 100k − 35k
    }

    public function test_approve_enforces_separation_of_duties(): void
    {
        $term = $this->term();
        $bursar = User::factory()->create();
        $budget = Budget::create(['term_id' => $term->id, 'category' => 'supplies', 'amount' => 5000]);
        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'Books', 'amount' => 2000, 'created_by' => $bursar->id]);

        $this->expectException(SeparationOfDutiesException::class);
        $expense->approve($bursar); // same user who created it
    }

    public function test_expense_lifecycle_and_guards(): void
    {
        $term = $this->term();
        $bursar = User::factory()->create();
        $approver = User::factory()->create();
        $budget = Budget::create(['term_id' => $term->id, 'category' => 'utilities', 'amount' => 5000]);
        $expense = Expense::create(['budget_id' => $budget->id, 'description' => 'Power', 'amount' => 2000, 'created_by' => $bursar->id]);

        // Can't pay before approval.
        try {
            $expense->markPaid();
            $this->fail('Expected RuntimeException paying an unapproved expense.');
        } catch (RuntimeException $e) {
            $this->assertTrue(true);
        }

        $expense->approve($approver);
        $this->assertSame(ExpenseStatus::Approved, $expense->fresh()->status);
        $this->assertSame($approver->id, $expense->fresh()->approved_by);

        $expense->markPaid('SIM-PAYOUT-9');
        $this->assertSame(ExpenseStatus::Paid, $expense->fresh()->status);
        $this->assertSame('SIM-PAYOUT-9', $expense->fresh()->paid_reference);

        // Can't approve again once it's left pending.
        $this->expectException(RuntimeException::class);
        $expense->approve($approver);
    }

    public function test_financial_foreign_keys_restrict_deletion(): void
    {
        $term = $this->term();
        $student = Student::create(['admission_number' => 'ADM003', 'name' => 'Carol']);
        FeeCharge::create(['student_id' => $student->id, 'term_id' => $term->id, 'description' => 'Tuition', 'amount' => 1000]);

        // A student with ledger history cannot be hard-deleted (restrictOnDelete).
        $this->expectException(QueryException::class);
        $student->delete();
    }
}
