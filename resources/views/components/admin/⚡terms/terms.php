<?php

use App\Models\Term;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public ?int $year = null;

    public string $starts_on = '';

    public string $ends_on = '';

    public bool $is_current = false;

    public function mount(): void
    {
        $this->guardAdmin();
        $this->year = (int) date('Y');
    }

    #[Computed]
    public function terms()
    {
        return Term::orderByDesc('year')->orderBy('starts_on')->orderBy('name')->get();
    }

    public function openCreate(): void
    {
        $this->guardAdmin();
        $this->reset(['editingId', 'name', 'starts_on', 'ends_on', 'is_current']);
        $this->year = (int) date('Y');
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->guardAdmin();
        $term = Term::findOrFail($id);
        $this->editingId = $term->id;
        $this->name = $term->name;
        $this->year = $term->year;
        $this->starts_on = $term->starts_on?->toDateString() ?? '';
        $this->ends_on = $term->ends_on?->toDateString() ?? '';
        $this->is_current = $term->is_current;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardAdmin();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('terms', 'name')->where('year', $this->year)->ignore($this->editingId)],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'is_current' => ['boolean'],
        ]);

        // The Term model's saved hook clears is_current on the other terms.
        Term::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', 'Term saved.');
    }

    public function makeCurrent(int $id): void
    {
        $this->guardAdmin();
        Term::findOrFail($id)->makeCurrent();
        session()->flash('status', 'Current term updated.');
    }

    protected function guardAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);
    }
};
