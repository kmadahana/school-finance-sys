<?php

use App\Models\Income;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    use WithPagination;

    public string $source = '';

    public function mount(): void
    {
        $this->guardView();
    }

    #[Computed]
    public function rows()
    {
        return Income::with('student')
            ->when($this->source !== '', fn ($q) => $q->where('source', $this->source))
            ->latest('paid_at')->latest('id')
            ->paginate(15);
    }

    protected function guardView(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['bursar', 'principal', 'deputy_principal']), 403);
    }
};
