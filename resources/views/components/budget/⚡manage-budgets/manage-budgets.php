<?php

use App\Enums\BudgetStatus;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Term;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public ?int $term_id = null;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $category = '';

    public ?string $amount = null;

    public function mount(): void
    {
        $this->guardView();
        $this->term_id = Term::current()->value('id') ?? Term::value('id');
    }

    #[Computed]
    public function terms()
    {
        return Term::orderByDesc('year')->orderBy('name')->get();
    }

    #[Computed]
    public function budgets()
    {
        return Budget::where('term_id', $this->term_id)->orderBy('category')->get();
    }

    public function openCreate(): void
    {
        $this->guardManage();
        $this->reset(['editingId', 'category', 'amount']);
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->guardManage();
        $budget = Budget::findOrFail($id);
        $this->editingId = $budget->id;
        $this->category = $budget->category;
        $this->amount = $budget->amount;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardManage();

        $data = $this->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'category' => [
                'required', 'string', 'max:255',
                // One allocation per category per term.
                Rule::unique('budgets', 'category')
                    ->where('term_id', $this->term_id)
                    ->ignore($this->editingId),
            ],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        // Allocating or editing (re)sets the budget to PENDING — it needs (re)approval
        // before it's active/spendable.
        $budget = Budget::updateOrCreate(
            ['id' => $this->editingId],
            [
                'term_id' => $data['term_id'], 'category' => $data['category'], 'amount' => $data['amount'],
                'status' => BudgetStatus::Pending,
                'approved_by' => null, 'approved_at' => null,
                'created_by' => Budget::find($this->editingId)?->created_by ?? auth()->id(),
            ],
        );

        AuditLog::record($this->editingId ? 'budget.updated' : 'budget.allocated', $budget,
            ($this->editingId ? 'Updated' : 'Allocated')." {$data['category']} budget of KES ".number_format((float) $data['amount'], 2).' (pending approval)',
            ['category' => $data['category'], 'amount' => $data['amount'], 'term_id' => $data['term_id']]);

        $this->showForm = false;
        session()->flash('status', 'Budget saved — it is pending approval by a principal or deputy.');
    }

    public function approve(int $id): void
    {
        $this->guardApprover();
        $budget = Budget::findOrFail($id);
        $budget->approve(auth()->user());
        AuditLog::record('budget.approved', $budget, "Approved {$budget->category} budget of KES ".number_format((float) $budget->amount, 2));
        session()->flash('status', "{$budget->category} budget approved and is now active.");
    }

    public function reject(int $id): void
    {
        $this->guardApprover();
        $budget = Budget::findOrFail($id);
        $budget->reject(auth()->user());
        AuditLog::record('budget.rejected', $budget, "Rejected {$budget->category} budget");
        session()->flash('status', "{$budget->category} budget rejected.");
    }

    protected function guardView(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['bursar', 'principal', 'deputy_principal']), 403);
    }

    protected function guardManage(): void
    {
        // Only the bursar allocates/edits budgets.
        abort_unless(auth()->user()?->hasRole('bursar'), 403);
    }

    protected function guardApprover(): void
    {
        // Only principal/deputy approve or reject budgets.
        abort_unless(auth()->user()?->hasAnyRole(['principal', 'deputy_principal']), 403);
    }
};
