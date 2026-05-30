<?php

use App\Enums\ExpenseStatus;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\FeeCharge;
use App\Models\Income;
use App\Models\Term;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    #[Computed]
    public function term(): ?Term
    {
        return Term::current()->first();
    }

    /** Finance summary, scoped to the current term where applicable. */
    #[Computed]
    public function finance(): array
    {
        $termId = $this->term?->id;
        $committed = [ExpenseStatus::Approved->value, ExpenseStatus::Paid->value];

        $income = Income::when($termId, fn ($q) => $q->where('term_id', $termId))->sum('amount');
        $expensesPaid = Expense::paid()
            ->when($termId, fn ($q) => $q->whereHas('budget', fn ($b) => $b->where('term_id', $termId)))
            ->sum('amount');

        $feeCharged = FeeCharge::when($termId, fn ($q) => $q->where('term_id', $termId))->sum('amount');
        $feeCollected = Income::whereNotNull('student_id')
            ->when($termId, fn ($q) => $q->where('term_id', $termId))->sum('amount');

        $allocated = Budget::approved()->when($termId, fn ($q) => $q->where('term_id', $termId))->sum('amount');
        $spent = Expense::whereIn('status', $committed)
            ->when($termId, fn ($q) => $q->whereHas('budget', fn ($b) => $b->where('term_id', $termId)))
            ->sum('amount');

        return [
            'income' => (float) $income,
            'expenses_paid' => (float) $expensesPaid,
            'net' => (float) $income - (float) $expensesPaid,
            'fee_charged' => (float) $feeCharged,
            'fee_collected' => (float) $feeCollected,
            'collection_rate' => $feeCharged > 0 ? round($feeCollected / $feeCharged * 100, 1) : 0.0,
            'budget_allocated' => (float) $allocated,
            'budget_spent' => (float) $spent,
            'budget_remaining' => (float) $allocated - (float) $spent,
            'unmatched' => Income::unmatched()->count(),
            'pending_approvals' => Expense::pending()->count(),
        ];
    }

    /** Admin overview (admin doesn't touch money). */
    #[Computed]
    public function admin(): array
    {
        return [
            'users' => User::count(),
            'active' => User::where('is_active', true)->count(),
            'unassigned' => User::doesntHave('roles')->count(),
        ];
    }
};
