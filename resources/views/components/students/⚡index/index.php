<?php

use App\Models\Student;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    use WithPagination;

    public string $search = '';

    // 'class' = group by class/form; 'admission' = flat, ordered by admission number asc.
    public string $grouping = 'class';

    public string $formFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $admission_number = '';

    public string $name = '';

    public string $form = 'Form 1';

    public string $stream = '';

    public string $guardian_name = '';

    public string $guardian_phone = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->guardManage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedGrouping(): void
    {
        $this->resetPage();
    }

    public function updatedFormFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function rows()
    {
        return Student::query()
            ->when($this->search !== '', function ($q) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")
                    ->orWhere('admission_number', 'like', "%{$this->search}%"));
            })
            ->when($this->formFilter !== '', fn ($q) => $q->where('form', $this->formFilter))
            ->when(
                $this->grouping === 'class',
                // Group by class: order by form, stream, then admission number.
                fn ($q) => $q->orderBy('form')->orderBy('stream')->orderBy('admission_number'),
                // Otherwise a flat list ordered by admission number ascending.
                fn ($q) => $q->orderBy('admission_number'),
            )
            ->paginate(20);
    }

    public function openCreate(): void
    {
        $this->guardManage();
        $this->reset(['editingId', 'admission_number', 'name', 'stream', 'guardian_name', 'guardian_phone']);
        $this->form = 'Form 1';
        $this->is_active = true;
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->guardManage();
        $s = Student::findOrFail($id);
        $this->editingId = $s->id;
        $this->admission_number = $s->admission_number;
        $this->name = $s->name;
        $this->form = $s->form ?? 'Form 1';
        $this->stream = $s->stream ?? '';
        $this->guardian_name = $s->guardian_name ?? '';
        $this->guardian_phone = $s->guardian_phone ?? '';
        $this->is_active = $s->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardManage();

        $data = $this->validate([
            'admission_number' => ['required', 'string', 'max:50', Rule::unique('students', 'admission_number')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'form' => ['required', 'string', 'max:50'],
            'stream' => ['nullable', 'string', 'max:50'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        Student::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Student updated.' : 'Student added.');
    }

    public function toggleActive(int $id): void
    {
        $this->guardManage();
        $s = Student::findOrFail($id);
        $s->update(['is_active' => ! $s->is_active]);
        session()->flash('status', "{$s->name} is now ".($s->is_active ? 'active' : 'inactive').'.');
    }

    protected function guardManage(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['bursar', 'admin']), 403);
    }
};
