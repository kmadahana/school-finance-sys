<?php

use App\Enums\IncomeStatus;
use App\Models\AuditLog;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public bool $showAssign = false;

    public ?int $assigningId = null;

    public string $assignAdmission = '';

    public ?int $assignTermId = null;

    public function mount(): void
    {
        $this->guardBursar();
    }

    #[Computed]
    public function payments()
    {
        return Income::unmatched()->latest('paid_at')->latest('id')->get();
    }

    #[Computed]
    public function terms()
    {
        return Term::orderByDesc('year')->orderBy('name')->get();
    }

    /** Live preview of the student the entered admission number resolves to. */
    #[Computed]
    public function student(): ?Student
    {
        return filled($this->assignAdmission)
            ? Student::where('admission_number', trim($this->assignAdmission))->first()
            : null;
    }

    public function openAssign(int $id): void
    {
        $this->guardBursar();

        $income = Income::unmatched()->findOrFail($id);
        $this->assigningId = $income->id;
        // Pre-fill with what the payer originally typed, so the bursar can fix a typo.
        $this->assignAdmission = (string) $income->typed_admission_number;
        $this->assignTermId = $income->term_id ?? Term::current()->value('id');
        $this->showAssign = true;
    }

    public function assign(): void
    {
        $this->guardBursar();

        $this->validate([
            'assignAdmission' => ['required', 'string'],
            'assignTermId' => ['nullable', 'exists:terms,id'],
        ]);

        $student = Student::where('admission_number', trim($this->assignAdmission))->first();
        if (! $student) {
            throw ValidationException::withMessages([
                'assignAdmission' => __('No student found with that admission number.'),
            ]);
        }

        // Only ever resolve a still-unmatched row (guards against double assignment).
        $income = Income::unmatched()->findOrFail($this->assigningId);
        $income->update([
            'student_id' => $student->id,
            'term_id' => $this->assignTermId,
            'status' => IncomeStatus::Matched,
        ]);

        AuditLog::record('income.assigned', $income,
            "Assigned unmatched payment (ref {$income->reference}) to {$student->name} ({$student->admission_number})",
            ['amount' => $income->amount, 'student_id' => $student->id, 'reference' => $income->reference]);

        $this->showAssign = false;
        $this->reset(['assigningId', 'assignAdmission', 'assignTermId']);
        session()->flash('status', "Payment assigned to {$student->name}.");
    }

    protected function guardBursar(): void
    {
        abort_unless(auth()->user()?->hasRole('bursar'), 403);
    }
};
