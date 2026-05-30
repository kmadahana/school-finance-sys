<?php

use App\Models\FeeCharge;
use App\Models\FeeStructure;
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

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?string $struct_form = null; // null = all forms

    public string $name = '';

    public ?string $amount = null;

    public function mount(): void
    {
        $this->guardBursar();
        $this->term_id = Term::current()->value('id') ?? Term::value('id');
    }

    #[Computed]
    public function terms()
    {
        return Term::orderByDesc('year')->orderBy('name')->get();
    }

    #[Computed]
    public function structures()
    {
        return FeeStructure::where('term_id', $this->term_id)->orderBy('form')->orderBy('name')->get();
    }

    public function openCreate(): void
    {
        $this->guardBursar();
        $this->reset(['editingId', 'struct_form', 'name', 'amount']);
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->guardBursar();
        $fs = FeeStructure::findOrFail($id);
        $this->editingId = $fs->id;
        $this->struct_form = $fs->form;
        $this->name = $fs->name;
        $this->amount = $fs->amount;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardBursar();

        $data = $this->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'struct_form' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        FeeStructure::updateOrCreate(
            ['id' => $this->editingId],
            ['term_id' => $data['term_id'], 'form' => $data['struct_form'] ?: null, 'name' => $data['name'], 'amount' => $data['amount']],
        );

        $this->showForm = false;
        session()->flash('status', 'Fee structure saved.');
    }

    /**
     * Generate fee_charges for the term from every structure, for active students whose
     * form matches (or all forms when the structure has no form). Idempotent — skips a
     * student that already has that structure's charge for the term.
     */
    public function generateCharges(): void
    {
        $this->guardBursar();
        $term = Term::findOrFail($this->term_id);
        $created = 0;

        foreach (FeeStructure::where('term_id', $term->id)->get() as $fs) {
            Student::active()
                ->when($fs->form, fn ($q) => $q->where('form', $fs->form))
                ->chunkById(200, function ($students) use ($fs, $term, &$created) {
                    foreach ($students as $student) {
                        $exists = FeeCharge::where('student_id', $student->id)
                            ->where('term_id', $term->id)
                            ->where('fee_structure_id', $fs->id)->exists();

                        if (! $exists) {
                            FeeCharge::create([
                                'student_id' => $student->id,
                                'term_id' => $term->id,
                                'fee_structure_id' => $fs->id,
                                'description' => "{$fs->name} - {$term->name} {$term->year}",
                                'amount' => $fs->amount,
                            ]);
                            $created++;
                        }
                    }
                });
        }

        session()->flash('status', "Generated {$created} new charge(s) for {$term->name} {$term->year}.");
    }

    protected function guardBursar(): void
    {
        abort_unless(auth()->user()?->hasRole('bursar'), 403);
    }
};
