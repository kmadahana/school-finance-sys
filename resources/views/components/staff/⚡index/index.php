<?php

use App\Models\Staff;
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

    public string $category = 'bom_teacher';

    public string $phone = '';

    public string $id_number = '';

    public ?string $base_salary = '0';

    public string $extra_duty = '';

    public ?string $allowance = '0';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->guardBursar();
    }

    #[Computed]
    public function members()
    {
        return Staff::orderBy('category')->orderBy('name')->get();
    }

    public function openCreate(): void
    {
        $this->guardBursar();
        $this->reset(['editingId', 'name', 'phone', 'id_number', 'extra_duty']);
        $this->category = 'bom_teacher';
        $this->base_salary = '0';
        $this->allowance = '0';
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->guardBursar();
        $s = Staff::findOrFail($id);
        $this->editingId = $s->id;
        $this->name = $s->name;
        $this->category = $s->category;
        $this->phone = $s->phone ?? '';
        $this->id_number = $s->id_number ?? '';
        $this->base_salary = $s->base_salary;
        $this->extra_duty = $s->extra_duty ?? '';
        $this->allowance = $s->allowance;
        $this->is_active = $s->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardBursar();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Staff::CATEGORIES)],
            'phone' => ['nullable', 'string', 'max:30'],
            'id_number' => ['nullable', 'string', 'max:30'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'extra_duty' => ['nullable', 'string', 'max:255'],
            'allowance' => ['required', 'numeric', 'min:0'],
        ]);

        Staff::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Staff member updated.' : 'Staff member added.');
    }

    public function toggleActive(int $id): void
    {
        $this->guardBursar();
        $s = Staff::findOrFail($id);
        $s->update(['is_active' => ! $s->is_active]);
        session()->flash('status', "{$s->name} is now ".($s->is_active ? 'active' : 'inactive').'.');
    }

    // Admin manages payroll setup (#5); bursar also manages payees.
    protected function guardBursar(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'bursar']), 403);
    }
};
