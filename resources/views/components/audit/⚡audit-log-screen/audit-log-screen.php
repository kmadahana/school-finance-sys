<?php

use App\Models\AuditLog;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    use WithPagination;

    public string $action = '';

    public function mount(): void
    {
        $this->guardView();
    }

    #[Computed]
    public function actions()
    {
        return AuditLog::query()->distinct()->orderBy('action')->pluck('action');
    }

    #[Computed]
    public function logs()
    {
        return AuditLog::with('user')
            ->when($this->action !== '', fn ($q) => $q->where('action', $this->action))
            ->latest('id')
            ->paginate(20);
    }

    protected function guardView(): void
    {
        // Read-only oversight: admin (governance) and principal (financial visibility).
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'principal']), 403);
    }
};
