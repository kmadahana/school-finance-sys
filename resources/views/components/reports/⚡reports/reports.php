<?php

use App\Enums\ExpenseStatus;
use App\Models\Budget;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public ?int $term_id = null;

    public string $admission_number = '';

    public function mount(): void
    {
        $this->guardView();
        $this->term_id = Term::current()->value('id');
    }

    #[Computed]
    public function terms()
    {
        return Term::orderByDesc('year')->orderBy('name')->get();
    }

    /** Income statement by source. */
    #[Computed]
    public function incomeBySource()
    {
        return Income::query()
            ->when($this->term_id, fn ($q) => $q->where('term_id', $this->term_id))
            ->selectRaw('source, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('source')->orderByDesc('total')->get();
    }

    /** Expense report by category (allocation vs committed vs paid). */
    #[Computed]
    public function expenseByCategory()
    {
        return Budget::query()
            ->when($this->term_id, fn ($q) => $q->where('term_id', $this->term_id))
            ->orderBy('category')->get()
            ->map(fn (Budget $b) => [
                'category' => $b->category,
                'allocated' => (float) $b->amount,
                'spent' => (float) $b->spent,
                'paid' => (float) $b->expenses()->where('status', ExpenseStatus::Paid->value)->sum('amount'),
            ]);
    }

    #[Computed]
    public function student(): ?Student
    {
        return filled($this->admission_number)
            ? Student::where('admission_number', trim($this->admission_number))->first()
            : null;
    }

    /** Per-student fee statement: chronological ledger with a running balance. */
    #[Computed]
    public function statement(): array
    {
        $student = $this->student;
        if (! $student) {
            return ['entries' => [], 'charged' => 0.0, 'paid' => 0.0, 'balance' => 0.0];
        }

        $charges = $student->feeCharges()
            ->when($this->term_id, fn ($q) => $q->where('term_id', $this->term_id))->get()
            ->map(fn ($c) => ['date' => $c->created_at, 'desc' => $c->description, 'debit' => (float) $c->amount, 'credit' => 0.0]);

        $payments = $student->payments()
            ->when($this->term_id, fn ($q) => $q->where('term_id', $this->term_id))->get()
            ->map(fn ($p) => ['date' => $p->paid_at ?? $p->created_at, 'desc' => ucfirst($p->source->value).' payment'.($p->reference ? " ({$p->reference})" : ''), 'debit' => 0.0, 'credit' => (float) $p->amount]);

        // Merge and sort chronologically, then accumulate the running balance.
        $entries = $charges->concat($payments)->sortBy('date')->values();
        $running = 0.0;
        $entries = $entries->map(function ($e) use (&$running) {
            $running += $e['debit'] - $e['credit'];
            $e['balance'] = $running;

            return $e;
        });

        return [
            'entries' => $entries->all(),
            'charged' => (float) $charges->sum('debit'),
            'paid' => (float) $payments->sum('credit'),
            'balance' => $running,
        ];
    }

    protected function guardView(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['bursar', 'principal', 'deputy_principal']), 403);
    }
};
