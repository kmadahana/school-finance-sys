<?php

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Staff;
use App\Models\Term;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public ?int $budget_id = null;

    public string $period = '';

    public function mount(): void
    {
        $this->guardBursar();
        $this->period = now()->format('F Y'); // e.g. "May 2026"

        // Default to the current term's approved salaries budget if there is one.
        $termId = Term::current()->value('id');
        $this->budget_id = Budget::approved()
            ->when($termId, fn ($q) => $q->where('term_id', $termId))
            ->where('category', 'salaries')->value('id')
            ?? Budget::approved()->when($termId, fn ($q) => $q->where('term_id', $termId))->value('id');
    }

    #[Computed]
    public function budgets()
    {
        // Payroll is paid from an approved (active) budget.
        return Budget::approved()->with('term')->orderBy('category')->get();
    }

    /** Active payees the school actually pays (base + allowance > 0). */
    #[Computed]
    public function staff()
    {
        return Staff::active()->orderBy('category')->orderBy('name')->get()
            ->filter(fn (Staff $s) => (float) $s->monthly_pay > 0)->values();
    }

    /** staff_ids already in a payroll run for the chosen period. */
    #[Computed]
    public function alreadyRun(): array
    {
        return Expense::whereNotNull('staff_id')
            ->where('payroll_period', $this->period)
            ->pluck('staff_id')->all();
    }

    public function generatePayroll(): void
    {
        $this->guardBursar();

        $this->validate([
            'budget_id' => ['required', Rule::exists('budgets', 'id')->where('status', 'approved')],
            'period' => ['required', 'string', 'max:50'],
        ]);

        $created = 0;
        $total = 0.0;

        foreach ($this->staff as $member) {
            // Idempotent: one payroll expense per staff per period.
            if (Expense::where('staff_id', $member->id)->where('payroll_period', $this->period)->exists()) {
                continue;
            }

            $label = $member->extra_duty
                ? "{$member->extra_duty} allowance"
                : str($member->category)->replace('_', ' ').' salary';

            Expense::create([
                'budget_id' => $this->budget_id,
                'staff_id' => $member->id,
                'description' => "Payroll {$this->period} — {$label}",
                'amount' => $member->monthly_pay, // base + allowance (allowance-only for TSC teachers)
                'created_by' => auth()->id(),
                'payroll_period' => $this->period,
            ]);

            $created++;
            $total += (float) $member->monthly_pay;
        }

        AuditLog::record('payroll.generated', null,
            "Generated {$created} payroll request(s) for {$this->period} (KES ".number_format($total, 2).')',
            ['period' => $this->period, 'count' => $created, 'total' => $total, 'budget_id' => $this->budget_id]);

        session()->flash('status', $created > 0
            ? "Created {$created} payroll request(s) for {$this->period}, totalling KES ".number_format($total, 2).'. Approve them on the Approvals screen.'
            : "No new payroll requests — everyone is already covered for {$this->period}.");
    }

    protected function guardBursar(): void
    {
        abort_unless(auth()->user()?->hasRole('bursar'), 403);
    }
};
