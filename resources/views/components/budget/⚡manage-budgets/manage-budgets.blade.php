<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Budgets</flux:heading>
            <flux:text class="mt-1">Bursar allocates; a principal or deputy approves before a budget becomes active. Totals below count active (approved) budgets only.</flux:text>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <flux:select wire:model.live="term_id" class="w-48">
                @foreach ($this->terms as $term)
                    <flux:select.option value="{{ $term->id }}">{{ $term->name }} {{ $term->year }}</flux:select.option>
                @endforeach
            </flux:select>
            @role('bursar')
                <flux:button wire:click="openCreate" variant="primary" icon="plus">Allocate</flux:button>
            @endrole
        </div>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    @php
        $active = $this->budgets->filter(fn ($b) => $b->isApproved());
        $totalAllocated = $active->sum(fn ($b) => (float) $b->amount);
        $totalSpent = $active->sum(fn ($b) => (float) $b->spent);
    @endphp

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <flux:card><flux:text>Active allocation</flux:text><flux:heading size="lg" class="mt-1">KES {{ number_format($totalAllocated, 2) }}</flux:heading></flux:card>
        <flux:card><flux:text>Spent (committed)</flux:text><flux:heading size="lg" class="mt-1">KES {{ number_format($totalSpent, 2) }}</flux:heading></flux:card>
        <flux:card><flux:text>Remaining</flux:text><flux:heading size="lg" class="mt-1">KES {{ number_format($totalAllocated - $totalSpent, 2) }}</flux:heading></flux:card>
    </div>

    <div class="mt-8 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Category</flux:table.column>
                <flux:table.column align="end">Allocated</flux:table.column>
                <flux:table.column align="end">Spent</flux:table.column>
                <flux:table.column align="end">Remaining</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->budgets as $budget)
                    @php
                        $alloc = (float) $budget->amount;
                        $spent = (float) $budget->spent;
                        $over = $spent > $alloc;
                        $statusColor = ['pending' => 'amber', 'approved' => 'emerald', 'rejected' => 'red'][$budget->status->value];
                    @endphp
                    <flux:table.row :key="$budget->id">
                        <flux:table.cell variant="strong">{{ $budget->category }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format($alloc, 2) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ number_format($spent, 2) }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <span class="{{ $over ? 'text-red-600 dark:text-red-400 font-semibold' : '' }}">{{ number_format($alloc - $spent, 2) }}</span>
                        </flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$statusColor">{{ $budget->status->value }}</flux:badge></flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                @hasanyrole('principal|deputy_principal')
                                    @if ($budget->status->value === 'pending')
                                        <flux:button wire:click="approve({{ $budget->id }})" size="xs" variant="primary">Approve</flux:button>
                                        <flux:button wire:click="reject({{ $budget->id }})" size="xs" variant="subtle">Reject</flux:button>
                                    @endif
                                @endhasanyrole
                                @role('bursar')
                                    <flux:button wire:click="openEdit({{ $budget->id }})" size="xs" variant="subtle">Edit</flux:button>
                                @endrole
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6"><flux:text>No budgets allocated for this term yet.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    {{-- Allocate / edit modal --}}
    <flux:modal wire:model="showForm" class="md:w-96">
        <form wire:submit="save" class="flex flex-col gap-6">
            <flux:heading size="lg">{{ $editingId ? 'Edit allocation' : 'New allocation' }}</flux:heading>
            <flux:text>Saving sends this budget for approval before it can be spent against.</flux:text>
            <flux:field>
                <flux:label>Category</flux:label>
                <flux:input wire:model="category" placeholder="e.g. maintenance, salaries, utilities" required />
                <flux:error name="category" />
            </flux:field>
            <flux:input wire:model="amount" label="Amount (KES)" type="number" step="0.01" min="0" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
