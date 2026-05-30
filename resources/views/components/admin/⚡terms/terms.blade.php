<x-app-shell>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Terms</flux:heading>
            <flux:text class="mt-1">Manage the school year's terms and set the current one. Only one term is current at a time.</flux:text>
        </div>
        <flux:button wire:click="openCreate" variant="primary" icon="plus">Add term</flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="mt-8 overflow-x-auto">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Term</flux:table.column>
                <flux:table.column>Year</flux:table.column>
                <flux:table.column>Starts</flux:table.column>
                <flux:table.column>Ends</flux:table.column>
                <flux:table.column>Current</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->terms as $term)
                    <flux:table.row :key="$term->id">
                        <flux:table.cell variant="strong">{{ $term->name }}</flux:table.cell>
                        <flux:table.cell>{{ $term->year }}</flux:table.cell>
                        <flux:table.cell>{{ $term->starts_on?->format('d M Y') ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $term->ends_on?->format('d M Y') ?? '—' }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($term->is_current)
                                <flux:badge size="sm" color="emerald" icon="check">Current</flux:badge>
                            @else
                                <flux:text size="sm">—</flux:text>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-1">
                                @unless ($term->is_current)
                                    <flux:button wire:click="makeCurrent({{ $term->id }})" size="xs" variant="subtle">Make current</flux:button>
                                @endunless
                                <flux:button wire:click="openEdit({{ $term->id }})" size="xs" variant="subtle">Edit</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6"><flux:text>No terms yet. Add the three terms for the school year.</flux:text></flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    {{-- Create / edit modal --}}
    <flux:modal wire:model="showForm" class="w-full md:w-96">
        <form wire:submit="save" class="flex flex-col gap-6">
            <flux:heading size="lg">{{ $editingId ? 'Edit term' : 'Add term' }}</flux:heading>

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="name" label="Name" placeholder="e.g. Term 1" required />
                <flux:input wire:model="year" label="Year" type="number" min="2000" max="2100" required />
            </div>
            <flux:error name="name" />

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="starts_on" label="Start date" type="date" required />
                <flux:input wire:model="ends_on" label="End date" type="date" required />
            </div>
            <flux:error name="ends_on" />

            <flux:checkbox wire:model="is_current" label="This is the current term" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </flux:modal>
</x-app-shell>
