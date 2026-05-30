<?php

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Staff;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public bool $showCreate = false;

    public ?int $budget_id = null;

    public string $payee_type = 'staff';

    public ?int $staff_id = null;

    public string $payee_name = '';

    public ?string $amount = null;

    public string $description = '';

    public function mount(): void
    {
        $this->guardView();
    }

    #[Computed]
    public function expenses()
    {
        return Expense::with(['budget', 'staff', 'creator', 'approver'])->latest('id')->get();
    }

    #[Computed]
    public function budgets()
    {
        // Only approved (active) budgets can be spent against.
        return Budget::approved()->with('term')->orderBy('category')->get();
    }

    #[Computed]
    public function staffMembers()
    {
        return Staff::active()->orderBy('name')->get();
    }

    /** The budget chosen in the create form, for the live over-budget warning. */
    #[Computed]
    public function selectedBudget(): ?Budget
    {
        return $this->budget_id ? Budget::find($this->budget_id) : null;
    }

    public function openCreate(): void
    {
        $this->guardBursar();
        $this->reset(['budget_id', 'payee_type', 'staff_id', 'payee_name', 'amount', 'description']);
        $this->payee_type = 'staff';
        $this->showCreate = true;
    }

    public function createExpense(): void
    {
        $this->guardBursar();

        $data = $this->validate([
            // Must be an APPROVED budget.
            'budget_id' => ['required', Rule::exists('budgets', 'id')->where('status', 'approved')],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'payee_type' => ['required', Rule::in(['staff', 'vendor'])],
            'staff_id' => ['nullable', 'required_if:payee_type,staff', 'exists:staff,id'],
            'payee_name' => ['nullable', 'required_if:payee_type,vendor', 'string', 'max:255'],
        ]);

        // We WARN (in the UI) when over budget but never block — the approver decides.
        $expense = Expense::create([
            'budget_id' => $data['budget_id'],
            'staff_id' => $data['payee_type'] === 'staff' ? $data['staff_id'] : null,
            'payee_name' => $data['payee_type'] === 'vendor' ? $data['payee_name'] : null,
            'description' => $data['description'],
            'amount' => $data['amount'],
            'created_by' => auth()->id(),
        ]);

        AuditLog::record('expense.requested', $expense,
            'Requested expense of KES '.number_format((float) $data['amount'], 2)." — {$data['description']}",
            ['amount' => $data['amount'], 'budget_id' => $data['budget_id']]);

        $this->showCreate = false;
        session()->flash('status', 'Expense request submitted for approval.');
    }

    public function approve(int $id): void
    {
        $this->guardApprover();
        $this->runWorkflow($id, fn (Expense $e) => $e->approve(auth()->user()), 'expense.approved', 'Expense approved.');
    }

    public function reject(int $id): void
    {
        $this->guardApprover();
        $this->runWorkflow($id, fn (Expense $e) => $e->reject(auth()->user()), 'expense.rejected', 'Expense rejected.');
    }

    public function markPaid(int $id): void
    {
        $this->guardBursar();
        // B2C payout is SIMULATED in sandbox — we record a mock disbursement reference.
        $this->runWorkflow($id, fn (Expense $e) => $e->markPaid('SIM-'.strtoupper(Str::random(10))), 'expense.paid', 'Expense paid (simulated M-PESA payout).');
    }

    /** Run a workflow transition, surfacing domain-rule violations as flash errors. */
    protected function runWorkflow(int $id, callable $action, string $auditAction, string $success): void
    {
        $expense = Expense::findOrFail($id);

        try {
            $action($expense);
            AuditLog::record($auditAction, $expense->refresh(),
                "{$success} (KES ".number_format((float) $expense->amount, 2).')',
                ['amount' => $expense->amount, 'paid_reference' => $expense->paid_reference]);
            session()->flash('status', $success);
        } catch (RuntimeException $e) {
            // Covers SeparationOfDutiesException (a RuntimeException) and the
            // wrong-status guards — surfaced to the user as a flash error.
            session()->flash('error', $e->getMessage());
        }
    }

    protected function guardView(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['bursar', 'principal', 'deputy_principal']), 403);
    }

    protected function guardBursar(): void
    {
        abort_unless(auth()->user()?->hasRole('bursar'), 403);
    }

    protected function guardApprover(): void
    {
        // Only principal/deputy approve or reject (separation of duties also enforced in the model).
        abort_unless(auth()->user()?->hasAnyRole(['principal', 'deputy_principal']), 403);
    }
};
