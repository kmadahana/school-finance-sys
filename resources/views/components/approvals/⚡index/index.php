<?php

use App\Models\AuditLog;
use App\Models\Expense;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public string $categoryFilter = '';

    public function mount(): void
    {
        $this->guardApprover();
    }

    /** Budget categories present among pending expenses, for the filter dropdown. */
    #[Computed]
    public function categories()
    {
        return Expense::pending()
            ->with('budget:id,category')->get()
            ->map(fn ($e) => $e->budget?->category)->filter()->unique()->sort()->values();
    }

    #[Computed]
    public function pending()
    {
        return Expense::with(['budget', 'staff', 'creator'])
            ->pending()
            ->when($this->categoryFilter !== '', fn ($q) => $q->whereHas('budget', fn ($b) => $b->where('category', $this->categoryFilter)))
            // Order by category so the list can be grouped under category headers.
            ->get()
            ->sortBy(fn ($e) => $e->budget?->category)
            ->values();
    }

    public function approve(int $id): void
    {
        $this->guardApprover();
        $this->run($id, fn (Expense $e) => $e->approve(auth()->user()), 'expense.approved', 'Expense approved.');
    }

    public function reject(int $id): void
    {
        $this->guardApprover();
        $this->run($id, fn (Expense $e) => $e->reject(auth()->user()), 'expense.rejected', 'Expense rejected.');
    }

    protected function run(int $id, callable $action, string $auditAction, string $success): void
    {
        $expense = Expense::findOrFail($id);

        try {
            $action($expense);
            AuditLog::record($auditAction, $expense->refresh(),
                $success.' (KES '.number_format((float) $expense->amount, 2).')',
                ['amount' => $expense->amount]);
            session()->flash('status', $success);
        } catch (RuntimeException $e) {
            // Separation of duties / wrong-status guards surface as a flash error.
            session()->flash('error', $e->getMessage());
        }
    }

    protected function guardApprover(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['principal', 'deputy_principal']), 403);
    }
};
