<?php

use App\Enums\IncomeStatus;
use App\Models\AuditLog;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public string $source = 'bank';

    public ?string $amount = null;

    public ?int $term_id = null;

    public string $admission_number = '';

    public string $payer_name = '';

    public string $reference = '';

    public string $phone = '';

    public string $paid_at = '';

    public function mount(): void
    {
        $this->guardBursar();
        $this->term_id = Term::current()->value('id');
        $this->paid_at = today()->toDateString();
    }

    #[Computed]
    public function terms()
    {
        return Term::orderByDesc('year')->orderBy('name')->get();
    }

    /** Live preview of the student the typed admission number resolves to (if any). */
    #[Computed]
    public function student(): ?Student
    {
        return filled($this->admission_number)
            ? Student::where('admission_number', trim($this->admission_number))->first()
            : null;
    }

    #[Computed]
    public function recent()
    {
        return Income::with('student')->latest('paid_at')->latest('id')->limit(8)->get();
    }

    public function record(): void
    {
        $this->guardBursar();

        $this->validate([
            // M-PESA income arrives automatically via C2B — manual entry is for the rest.
            'source' => ['required', Rule::in(['bank', 'government', 'donation', 'cash'])],
            'amount' => ['required', 'numeric', 'min:1'],
            'term_id' => ['nullable', 'exists:terms,id'],
            'admission_number' => ['nullable', 'string', 'max:255'],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255', Rule::unique('income', 'reference')->where('source', $this->source)],
            'phone' => ['nullable', 'string', 'max:30'],
            'paid_at' => ['required', 'date'],
        ]);

        // If an admission number was given it must resolve to a real student.
        $student = null;
        if (filled($this->admission_number)) {
            $student = Student::where('admission_number', trim($this->admission_number))->first();
            if (! $student) {
                throw ValidationException::withMessages([
                    'admission_number' => __('No student found with that admission number.'),
                ]);
            }
        }

        $income = Income::create([
            'student_id' => $student?->id,
            'term_id' => $this->term_id,
            'source' => $this->source,
            'amount' => $this->amount,
            'status' => IncomeStatus::Matched,
            'reference' => $this->reference ?: null,
            'payer_name' => $this->payer_name ?: null,
            'phone' => $this->phone ?: null,
            'paid_at' => $this->paid_at,
            'recorded_by' => auth()->id(),
        ]);

        AuditLog::record('income.recorded', $income,
            "Recorded {$this->source} income of KES ".number_format((float) $this->amount, 2),
            ['amount' => $this->amount, 'source' => $this->source, 'student_id' => $student?->id]);

        $this->reset(['amount', 'admission_number', 'payer_name', 'reference', 'phone']);
        session()->flash('status', 'Income recorded into the ledger.');
    }

    protected function guardBursar(): void
    {
        abort_unless(auth()->user()?->hasRole('bursar'), 403);
    }
};
